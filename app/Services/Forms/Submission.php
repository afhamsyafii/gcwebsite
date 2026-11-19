<?php

namespace App\Services\Forms;

use App\Jobs\SendFormDelivery;
use App\Models\CustomForm;
use App\Models\FormSubmission;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Submissions
{
    public function token(CustomForm $form): string
    {
        return Crypt::encryptString(json_encode(['form' => $form->id, 'version' => $form->version, 'nonce' => Str::uuid()->toString(), 'session' => hash('sha256', session()->token()), 'issued' => time()], JSON_THROW_ON_ERROR));
    }

    public function submit(CustomForm $form, Request $request): FormSubmission
    {
        try {
            $token = json_decode(Crypt::decryptString($request->string('submission_token')->toString()), true, 512, JSON_THROW_ON_ERROR);
            $valid = ($token['form'] ?? null) === $form->id && ($token['session'] ?? '') === hash('sha256', $request->session()->token()) && ($token['issued'] ?? 0) > time() - 7200 && Str::isUuid($token['nonce'] ?? '');
        } catch (\Throwable $e) {
            $valid = false;
        }
        if (! $valid) {
            throw ValidationException::withMessages(['submission_token' => 'This form expired. Reload it and try again.']);
        }
        $key = hash('sha256', $token['nonce']);
        $paths = [];
        try {
            $result = DB::transaction(function () use ($form, $request, $token, $key, &$paths) {
                $locked = CustomForm::whereKey($form->id)->lockForUpdate()->firstOrFail();
                // A previously accepted retry does not consume another single-use CAPTCHA token.
                $existing = FormSubmission::where('form_id', $locked->id)->where('idempotency_key', $key)->first();
                if ($existing) {
                    return $existing;
                }
                abort_unless($locked->available(), 409, 'This form is not accepting submissions.');
                if ($token['version'] !== $locked->version) {
                    throw ValidationException::withMessages(['submission_token' => 'The form changed. Reload it before submitting.']);
                }
                if (array_diff(array_keys($request->all()), ['_token', 'submission_token', 'values', 'g-recaptcha-response'])) {
                    throw ValidationException::withMessages(['values' => 'Unexpected submission parameters.']);
                }
                $captcha = app(Recaptcha::class);
                if ($captcha->required('custom', $locked->requires_recaptcha)) {
                    $response = $request->input('g-recaptcha-response');
                    $captcha->verify(is_string($response) ? $response : null);
                }
                $fields = $locked->fields->pluck('definition')->all();
                $input = $request->all('values')['values'] ?? [];
                if (! is_array($input)) {
                    throw ValidationException::withMessages(['values' => 'Invalid field values.']);
                }
                $values = app(FieldSchema::class)->values($fields, $input);
                $snapshots = [];
                $files = [];
                foreach ($fields as $f) {
                    if (! array_key_exists($f['key'], $values)) {
                        continue;
                    }
                    $value = $values[$f['key']];
                    if ($value instanceof UploadedFile) {
                        $path = $value->store('form-submissions', 'form_uploads');
                        if (! $path) {
                            throw new \RuntimeException('Private upload storage is unavailable.');
                        }
                        $paths[] = $path;
                        $files[] = ['key' => $f['key'], 'label' => $f['label'], 'disk' => 'form_uploads', 'path' => $path, 'name' => basename($value->getClientOriginalName()), 'size' => $value->getSize(), 'mime' => $value->getMimeType()];
                        $value = '[attachment]';
                    }
                    $snapshots[] = ['key' => $f['key'], 'label' => $f['label'], 'type' => $f['type'], 'value' => $value];
                }
                $submission = FormSubmission::create([
                    'form_id' => $locked->id, 'submission_reference' => Str::uuid()->toString(), 'idempotency_key' => $key,
                    'form_version' => $locked->version, 'values' => $snapshots, 'files' => $files, 'submitted_at' => now(),
                ]);
                CustomForm::withoutTimestamps(fn () => $locked->increment('submission_count'));
                $settings = $locked->settings ?? [];
                foreach (User::permitted('submissions.view')->whereIn('id', $settings['recipient_ids'] ?? [])->get() as $recipient) {
                    $this->delivery($submission, $recipient->email, 'admin');
                }
                $ack = $settings['acknowledgment_field'] ?? null;
                if ($ack && ! empty($values[$ack]) && filter_var($values[$ack], FILTER_VALIDATE_EMAIL)) {
                    $this->delivery($submission, $values[$ack], 'guest');
                }

                return $submission;
            });
        } catch (\Throwable $e) {
            foreach ($paths as $path) {
                Storage::disk('form_uploads')->delete($path);
            }
            throw $e;
        }
        // Queue failure must not roll back an accepted receipt or remove its files.
        // The durable outbox can be dispatched again by the recovery command.
        foreach (DB::table('form_deliveries')->where('form_submission_id', $result->id)->where('status', 'pending')->get() as $delivery) {
            try {
                SendFormDelivery::dispatch($delivery->id);
            } catch (\Throwable $e) {
            }
        }

        return $result;
    }

    private function delivery(FormSubmission $submission, string $recipient, string $kind): void
    {
        DB::table('form_deliveries')->insertGetId(['form_submission_id' => $submission->id, 'recipient' => $recipient, 'kind' => $kind, 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
    }

    public function anonymize(FormSubmission $submission): void
    {
        DB::transaction(function () use ($submission) {
            $submission = FormSubmission::whereKey($submission->id)->lockForUpdate()->firstOrFail();
            foreach ($submission->files as $file) {
                if (Storage::disk('form_uploads')->exists($file['path']) && ! Storage::disk('form_uploads')->delete($file['path'])) {
                    throw new \RuntimeException('Attachment removal failed; record retained for retry.');
                }
            }
            DB::table('form_deliveries')->where('form_submission_id', $submission->id)->delete();
            $submission->update(['values' => [], 'files' => [], 'internal_notes' => null, 'status' => 'archived', 'anonymized_at' => now(), 'reviewed_by' => auth()->id()]);
        });
    }
}
