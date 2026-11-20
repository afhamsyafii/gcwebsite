<?php

namespace App\Services\Website;

use App\Models\Contact;
use App\Models\ContactReceipt;
use App\Models\Notification;
use App\Models\Service;
use App\Security\Rbac;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class ContactSubmissions
{
    public function accept(string $key, array $data, ?int $service = null): ContactReceipt
    {
        try {
            $receipt = Rbac::mutate(function () use ($key, $data, $service) {
                // Consistent shared boundary with service deletion and notification administration.
                $job = $service ? Service::whereKey($service)->lockForUpdate()->firstOrFail() : null;
                $existing = ContactReceipt::whereKey($key)->lockForUpdate()->first();
                if ($existing) {
                    return $existing;
                }
                $values = Arr::only($data, ['full_name', 'email', 'phone', 'subject', 'message']);
                $kind = $job ? 'quote' : 'contact';
                if ($job) {
                    $values['subject'] = 'Service Quote Request: '.Str::substr($job->service_title, 0, 232);
                }
                $contact = Contact::create($values);
                $receipt = ContactReceipt::create(['submission_key' => $key, 'reference' => (string) Str::uuid(), 'contact_id' => $contact->id, 'service_id' => $job?->id, 'kind' => $kind, 'mail_status' => 'pending']);
                Notification::create(['type' => $kind, 'title' => $job ? 'New Quote Request Received' : 'New Mail Received', 'message' => $job ? 'A service quotation request is ready for review.' : 'A contact message is ready for review.', 'link' => route('admin.contacts.show', $contact->id, absolute: false), 'is_read' => false]);

                return $receipt;
            });
        } catch (\Throwable $e) {
            if ($e instanceof ModelNotFoundException || $e instanceof HttpExceptionInterface) {
                throw $e;
            }
            // Never attach database exceptions (which can contain contact SQL bindings).
            throw new ProcessingFailure('Contact acceptance temporarily unavailable.');
        }
        app(ContactMail::class)->dispatch($receipt);

        return $receipt;
    }
}
