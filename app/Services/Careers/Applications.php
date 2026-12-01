<?php

namespace App\Services\Careers;

use App\Models\Career;
use App\Models\CareerApplication;
use App\Models\CareerSubmissionReceipt;
use App\Models\Notification;
use App\Models\User;
use App\Security\Rbac;
use App\Services\ApplicantDocuments;
use App\Services\Forms\CaptchaScope;
use App\Services\Forms\Recaptcha;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class Applications
{
    private function fail(\Throwable $e): never
    {
        if ($e instanceof ModelNotFoundException || $e instanceof ValidationException || $e instanceof AuthenticationException || $e instanceof AuthorizationException || $e instanceof HttpExceptionInterface) {
            throw $e;
        }
        // Do not attach the previous QueryException: SQL bindings can contain applicant PII.
        throw new ProcessingFailure('Applicant processing temporarily unavailable.');
    }

    public function submit(int $career, string $key, array $data, array $files, #[\SensitiveParameter] mixed $captchaToken = null): string
    {
        $docs = app(ApplicantDocuments::class);
        $prepared = [];
        try {
            $existing = Rbac::mutate(function () use ($career, $key) {
                Career::open()->whereKey($career)->lockForUpdate()->firstOrFail();

                return CareerSubmissionReceipt::whereKey($key)->value('public_reference');
            });
            if ($existing) {
                return $existing;
            }
            $captcha = app(Recaptcha::class);
            $stamp = $captcha->verifyFor(CaptchaScope::CareerApplication, $captchaToken);
            $prepared = $docs->prepare($files, 2048);
            $result = Rbac::mutate(function () use ($career, $key, $data, $prepared, $docs, $captcha, $stamp) {
                $job = Career::open()->whereKey($career)->lockForUpdate()->firstOrFail();
                $old = CareerSubmissionReceipt::whereKey($key)->lockForUpdate()->first();
                if ($old) {
                    return $old->public_reference;
                }
                $captcha->assertCurrent(CaptchaScope::CareerApplication, $stamp);
                $app = new CareerApplication(Arr::only($data, ['full_name', 'email', 'phone', 'address', 'start_date', 'other']));
                $app->career_id = $job->id;
                $app->status = CareerApplication::STATUS_PENDING;
                $docs->adopt($app, $prepared);
                $app->save();
                $reference = (string) Str::uuid();
                CareerSubmissionReceipt::create(['submission_key' => $key, 'public_reference' => $reference, 'application_id' => $app->id, 'career_id' => $job->id, 'consent_version' => 'careers-v1', 'consented_at' => now()]);
                Notification::create(['type' => 'job', 'title' => 'New Job Application', 'message' => 'An application was received for '.$job->career_title.'.', 'link' => route('applications.show', $app->id, absolute: false), 'is_read' => false]);

                return $reference;
            });
            // Duplicate requests prepared their own files; referenced originals are always retained.
            $docs->abandon($prepared);

            return $result;
        } catch (\Throwable $e) {
            $docs->abandon($prepared);
            $this->fail($e);
        }
    }

    public function update(User $snapshot, string $epoch, int $id, string $version, array $data, array $files = []): CareerApplication
    {
        $docs = app(ApplicantDocuments::class);
        $prepared = [];
        try {
            $prepared = $docs->prepare($files);

            return Rbac::mutate(function () use ($snapshot, $epoch, $id, $version, $data, $prepared, $docs) {
                $actor = Access::actor($snapshot, $epoch, 'applications.update');
                $a = CareerApplication::whereKey($id)->lockForUpdate()->firstOrFail();
                Access::unchanged($a, $version);
                $a->fill(Arr::only($data, ['full_name', 'email', 'phone', 'address', 'start_date', 'other', 'status']));
                if (array_key_exists('internal_notes', $data)) {
                    $a->internal_notes = $data['internal_notes'];
                }
                $docs->adopt($a, $prepared);
                $a->save();
                Rbac::audit('career.application.updated', 'application:'.$id, ['status' => $a->status], $actor->id);

                return $a;
            });
        } catch (\Throwable $e) {
            $docs->abandon($prepared);
            $this->fail($e);
        }
    }

    public function delete(User $snapshot, string $epoch, int $id, string $version): void
    {
        try {
            Rbac::mutate(function () use ($snapshot, $epoch, $id, $version) {
                $actor = Access::actor($snapshot, $epoch, 'applications.delete');
                $a = CareerApplication::whereKey($id)->lockForUpdate()->firstOrFail();
                Access::unchanged($a, $version);
                $paths = array_filter([$a->resume_path, $a->additional_doc_path]);
                $a->delete();
                foreach (array_unique($paths) as $p) {
                    app(ApplicantDocuments::class)->retire($p);
                }
                Notification::where('type', 'job')->whereIn('link', [route('applications.show', $id, absolute: false), route('applications.show', $id)])->delete();
                Rbac::audit('career.application.deleted', 'application:'.$id, [], $actor->id);
            });
        } catch (\Throwable $e) {
            $this->fail($e);
        }
    }

    public function download(User $snapshot, string $epoch, int $id, string $field)
    {
        return Rbac::mutate(function () use ($snapshot, $epoch, $id, $field) {
            Access::actor($snapshot, $epoch, 'applications.download');
            $a = CareerApplication::whereKey($id)->lockForUpdate()->firstOrFail();
            try {
                $path = app(ApplicantDocuments::class)->path($a->$field ?? '');
                abort_unless(is_file($path), 404);
                $stream = fopen($path, 'rb');
                abort_if($stream === false, 404);
            } catch (\Throwable) {
                abort(404);
            }

            return response()->stream(function () use ($stream) {
                try {
                    fpassthru($stream);
                } finally {
                    fclose($stream);
                }
            }, 200, ['Content-Type' => 'application/octet-stream', 'Content-Disposition' => 'attachment; filename="'.basename($a->$field).'"', 'X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "sandbox; default-src 'none'", 'Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer', 'X-Robots-Tag' => 'noindex, nofollow']);
        });
    }
}
