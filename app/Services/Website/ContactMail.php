<?php

namespace App\Services\Website;

use App\Jobs\SendContactNotification;
use App\Models\ContactReceipt;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\DB;

final class ContactMail
{
    public function dispatch(ContactReceipt $receipt): void
    {
        // Use explicit dispatch within the catch, never PendingDispatch destruction.
        DB::afterCommit(function () use ($receipt) {
            try {
                if ($receipt->fresh()?->mail_status === 'pending') {
                    app(Dispatcher::class)->dispatch(new SendContactNotification($receipt->reference));
                }
            } catch (\Throwable) {
                $this->failedAdmission($receipt->reference);
            }
        });
    }

    public function failedAdmission(string $reference): void
    {
        try {
            ContactReceipt::where('reference', $reference)->where('mail_status', 'pending')->increment('dispatch_failures');
        } catch (\Throwable) {
            // The durable pending row remains the recovery source; no PII/exception logging.
        }
    }
}
