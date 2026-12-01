<?php

namespace App\Services\Website;

use App\Models\Contact;
use App\Models\ContactReceipt;
use App\Models\Notification;
use App\Models\Service;
use App\Security\Rbac;
use App\Services\Forms\CaptchaScope;
use App\Services\Forms\Recaptcha;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class ContactSubmissions
{
    public function accept(string $key, array $data, ?int $service = null, #[\SensitiveParameter] mixed $captchaToken = null): ContactReceipt
    {
        $scope = $service === null ? CaptchaScope::Contact : CaptchaScope::ServiceQuote;
        $captcha = app(Recaptcha::class);
        try {
            $stamp = ContactReceipt::whereKey($key)->exists() ? null : $captcha->verifyFor($scope, $captchaToken);
            [$receipt, $schedule] = Rbac::mutate(function () use ($key, $data, $service, $captcha, $scope, $stamp) {
                // Consistent shared boundary with service deletion and notification administration.
                $job = $service ? Service::whereKey($service)->lockForUpdate()->firstOrFail() : null;
                $existing = ContactReceipt::whereKey($key)->lockForUpdate()->first();
                if ($existing) {
                    // Legacy unprotected replays can still recover pending mail admission.
                    return [$existing, ! $captcha->requiredFor($scope)];
                }
                $captcha->assertCurrent($scope, $stamp);
                $values = Arr::only($data, ['full_name', 'email', 'phone', 'subject', 'message']);
                $kind = $job ? 'quote' : 'contact';
                if ($job) {
                    $values['subject'] = 'Service Quote Request: '.Str::substr($job->service_title, 0, 232);
                }
                $contact = Contact::create($values);
                $receipt = ContactReceipt::create(['submission_key' => $key, 'reference' => (string) Str::uuid(), 'contact_id' => $contact->id, 'service_id' => $job?->id, 'kind' => $kind, 'mail_status' => 'pending']);
                Notification::create(['type' => $kind, 'title' => $job ? 'New Quote Request Received' : 'New Mail Received', 'message' => $job ? 'A service quotation request is ready for review.' : 'A contact message is ready for review.', 'link' => route('admin.contacts.show', $contact->id, absolute: false), 'is_read' => false]);

                return [$receipt, true];
            });
        } catch (\Throwable $e) {
            if ($e instanceof ModelNotFoundException || $e instanceof HttpExceptionInterface || $e instanceof ValidationException) {
                throw $e;
            }
            // Never attach database exceptions (which can contain contact SQL bindings).
            throw new ProcessingFailure('Contact acceptance temporarily unavailable.');
        }
        if ($schedule) {
            app(ContactMail::class)->dispatch($receipt);
        }

        return $receipt;
    }
}
