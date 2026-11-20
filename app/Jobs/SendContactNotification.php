<?php

namespace App\Jobs;

use App\Models\Contact;
use App\Models\ContactReceipt;
use App\Security\Rbac;
use App\Services\Website\ContactMail;
use App\Support\SecureMail;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendContactNotification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 60;

    public function __construct(public string $reference) {}

    public function handle(): void
    {
        $claimed = false;
        try {
            SecureMail::check();
            $urls = SecureMail::urls();
            $id = Rbac::mutate(function () {
                $r = ContactReceipt::where('reference', $this->reference)->lockForUpdate()->first();
                if (! $r || $r->mail_status !== 'pending') {
                    return null;
                }
                if (! $r->contact_id || ! Contact::whereKey($r->contact_id)->exists()) {
                    $r->update(['mail_status' => 'cancelled']);

                    return null;
                }
                $r->update(['mail_status' => 'sending']);

                return $r->contact_id;
            });
            if (! $id) {
                return;
            }
            $claimed = true;
            // No visitor values, PII, tokens or attachments in email or queue payloads.
            // Network I/O does not hold the shared RBAC/database lock.
            $message = 'A website message is ready for authorized review: '.$urls->route('admin.contacts.show', $id);
            Mail::raw($message, fn ($m) => $m->from(config('mail.from.address'), config('mail.from.name'))->to('admin@goldcheers.com.my')->subject('Gold-Cheers website message received'));
            Rbac::mutate(fn () => ContactReceipt::where('reference', $this->reference)->where('mail_status', 'sending')->update(['mail_status' => 'sent']));
        } catch (\Throwable) {
            if (! $claimed) {
                app(ContactMail::class)->failedAdmission($this->reference);

                return;
            }
            try {
                Rbac::mutate(fn () => ContactReceipt::where('reference', $this->reference)->where('mail_status', 'sending')->update(['mail_status' => 'uncertain']));
            } catch (\Throwable) {
                // A durable sending claim also blocks automatic redelivery after interruption.
            }
        }
    }
}
