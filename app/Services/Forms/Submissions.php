<?php

namespace App\Services\Forms;

use App\Jobs\SendFormDelivery;
use App\Models\CustomForm;
use App\Models\FormDelivery;
use App\Models\FormSubmission;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Submissions
{
    public function token(CustomForm $form): string
    {
        return Crypt::encryptString(json_encode(['form' => $form->id, 'version' => $form->version, 'nonce' => (string) Str::uuid(), 'session' => hash('sha256', session()->token()), 'issued' => now()->timestamp], JSON_THROW_ON_ERROR));
    }

    public function submit(CustomForm $form, Request $request): FormSubmission
    {
        try {
            $raw = $request->input('submission_token');
            if (! is_string($raw) || strlen($raw) > 8192) {
                throw new \RuntimeException('Invalid form token.');
            }
            $token = json_decode(Crypt::decryptString($raw), true, 512, JSON_THROW_ON_ERROR);
            $valid = ($token['form'] ?? null) === $form->id && ($token['session'] ?? '') === hash('sha256', $request->session()->token())
                && ($token['issued'] ?? 0) > now()->subMinutes(config('forms.token_minutes'))->timestamp && $token['issued'] <= now()->addSeconds(10)->timestamp && Str::isUuid($token['nonce'] ?? '');
        } catch (\Throwable) {
            $valid = false;
        }
        if (! $valid) {
            throw ValidationException::withMessages(['submission_token' => 'Form session expired. Reload and try again.']);
        }
        $key = hash('sha256', $token['nonce']);
        $captcha = app(Recaptcha::class);
        $alreadyAccepted = FormSubmission::where('form_id', $form->id)->where('idempotency_key', $key)->exists();
        [$fields, $values] = $alreadyAccepted ? [[], []] : $this->validatedValues($form, $request, $token['version']);
        $stamp = $alreadyAccepted ? null : $captcha->verifyFor(CaptchaScope::CustomForms, $request->input('g-recaptcha-response'), $form->requires_recaptcha);

        [$result, $schedule] = DB::transaction(function () use ($form, $token, $key, $fields, $values, $captcha, $stamp, $alreadyAccepted) {
            $locked = CustomForm::whereKey($form->id)->lockForUpdate()->firstOrFail();
            $existing = FormSubmission::where('form_id', $locked->id)->where('idempotency_key', $key)->first();
            if ($existing) {
                return [$existing, ! $captcha->requiredFor(CaptchaScope::CustomForms, $locked->requires_recaptcha)];
            }
            abort_if($alreadyAccepted, 409, 'This receipt changed. Reload before submitting.');
            abort_unless($locked->available(), 409, 'This form is not accepting submissions.');
            if ($token['version'] !== $locked->version) {
                throw ValidationException::withMessages(['submission_token' => 'Form changed. Reload before submitting.']);
            }
            $captcha->assertCurrent(CaptchaScope::CustomForms, $stamp, $locked->requires_recaptcha);
            $files = app(PrivateFiles::class);
            $prefix = $files->prefix($locked->id, $key);
            if (! $files->remove($prefix)) {
                throw ValidationException::withMessages(['values' => 'Private storage requires recovery. Please try later.']);
            }
            try {
                $snapshots = [];
                $attachments = [];
                foreach ($fields as $f) {
                    if (! array_key_exists($f['key'], $values)) {
                        continue;
                    }
                    $value = $values[$f['key']];
                    if ($value instanceof UploadedFile) {
                        $attachments[] = $files->store($prefix, $value) + ['key' => $f['key'], 'label' => $f['label']];
                        $value = '[attachment]';
                    }
                    $snapshots[] = ['key' => $f['key'], 'label' => $f['label'], 'type' => $f['type'], 'value' => $value];
                }
                $submission = FormSubmission::create(['form_id' => $locked->id, 'submission_reference' => (string) Str::uuid(), 'idempotency_key' => $key, 'form_version' => $locked->version, 'values' => $snapshots, 'files' => $attachments, 'submitted_at' => now()]);
                CustomForm::withoutTimestamps(fn () => $locked->increment('submission_count'));
                $settings = $locked->settings ?? [];
                foreach (FormAccess::recipients($settings['recipient_ids'] ?? []) as $recipient) {
                    $this->delivery($submission, $recipient->email, 'admin', $settings['notification_subject'] ?? 'New Gold-Cheers submission', ($settings['notification_message'] ?? 'A submission is ready for review.')."\nReference: ".$submission->submission_reference."\nhttps://goldcheers.com.my/admin/form-submissions/".$submission->id, $recipient->id);
                }
                $ack = $settings['acknowledgment_field'] ?? null;
                if ($ack && is_string($values[$ack] ?? null) && filter_var($values[$ack], FILTER_VALIDATE_EMAIL)) {
                    $this->delivery($submission, $values[$ack], 'guest', 'Gold-Cheers submission received', ($settings['acknowledgment_message'] ?? 'Thank you. Gold-Cheers has received your submission.')."\nReference: ".$submission->submission_reference);
                }

                return [$submission, true];
            } catch (\Throwable $e) {
                // Still holding the form lock: never erase a concurrent winning receipt's files.
                $files->remove($prefix);
                throw $e;
            }
        });
        // Accepted records and attachments survive queue-admission/SMTP failure.
        if ($schedule) {
            foreach (FormDelivery::where('form_submission_id', $result->id)->where('status', 'pending')->get() as $delivery) {
                $this->dispatch($delivery);
            }
        }

        return $result;
    }

    private function validatedValues(CustomForm $form, Request $request, mixed $version): array
    {
        abort_unless($form->available(), 409, 'This form is not accepting submissions.');
        if ($version !== $form->version) {
            throw ValidationException::withMessages(['submission_token' => 'Form changed. Reload before submitting.']);
        }
        if (array_diff(array_keys($request->all()), ['_token', 'submission_token', 'values', 'g-recaptcha-response', 'form_context'])
            || $request->file('g-recaptcha-response') !== null) {
            throw ValidationException::withMessages(['values' => 'Unexpected submission parameters.']);
        }
        $context = $request->input('form_context');
        if ($request->filled('form_context') && (! is_scalar($context) || (string) $context !== (string) $form->id)) {
            throw ValidationException::withMessages(['values' => 'Form context changed. Reload before submitting.']);
        }
        $input = $request->all('values')['values'] ?? [];
        if (! is_array($input)) {
            throw ValidationException::withMessages(['values' => 'Invalid field values.']);
        }
        $fields = $form->fields->pluck('definition')->all();
        $values = app(FieldSchema::class)->values($fields, $input);
        $text = array_filter($values, fn ($value) => ! $value instanceof UploadedFile);
        $uploads = array_filter($values, fn ($value) => $value instanceof UploadedFile);
        if (strlen(json_encode($text, JSON_THROW_ON_ERROR)) > config('forms.max_text_bytes')
            || count($uploads) > config('forms.max_files')
            || array_sum(array_map(fn ($file) => $file->getSize(), $uploads)) > config('forms.max_upload_bytes')) {
            throw ValidationException::withMessages(['values' => 'Submission exceeds the text or attachment limits.']);
        }

        return [$fields, $values];
    }

    private function delivery(FormSubmission $submission, string $recipient, string $kind, string $subject, string $message, ?int $user = null): void
    {
        FormDelivery::create(['form_submission_id' => $submission->id, 'recipient' => $recipient, 'recipient_hash' => hash_hmac('sha256', strtolower($recipient), config('app.key')), 'recipient_user_id' => $user, 'kind' => $kind, 'subject' => $subject, 'message' => $message]);
    }

    public function dispatch(FormDelivery $delivery): bool
    {
        try {
            SendFormDelivery::dispatch($delivery->id);

            return true;
        } catch (\Throwable) {
            try {
                FormDelivery::whereKey($delivery->id)->where('status', 'pending')->increment('dispatch_failures');
            } catch (\Throwable) {
            }

            return false;
        }
    }
}
