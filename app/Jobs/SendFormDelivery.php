<?php

namespace App\Jobs;

use App\Models\FormSubmission;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class SendFormDelivery implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $deliveryId) {}

    public function handle(): void
    {
        // At-most-once claim; duplicate queue deliveries cannot send a second email.
        $claimed = DB::table('form_deliveries')->where('id', $this->deliveryId)->where('status', 'pending')->update(['status' => 'sending', 'updated_at' => now()]);
        if (! $claimed) {
            return;
        }
        try {
            DB::transaction(function () {
                $delivery = DB::table('form_deliveries')->find($this->deliveryId);
                if (! $delivery) {
                    return;
                }
                $submission = FormSubmission::whereKey($delivery->form_submission_id)->lockForUpdate()->first();
                // Re-read after the lock so retention/anonymization cannot race an email send.
                if (! $submission || $submission->anonymized_at || ! DB::table('form_deliveries')->where('id', $this->deliveryId)->exists()) {
                    return;
                }
                if ($delivery->kind === 'admin' && ! User::permitted('submissions.view')->where('email', $delivery->recipient)->exists()) {
                    DB::table('form_deliveries')->where('id', $this->deliveryId)->update(['status' => 'cancelled']);

                    return;
                }
                $settings = $submission->form->settings ?? [];
                $subject = $delivery->kind === 'admin' ? ($settings['notification_subject'] ?? 'New form submission') : 'Your Bestie form submission';
                $body = $delivery->kind === 'admin'
                    ? ($settings['notification_message'] ?? 'A new submission is ready for review.')."\nReference: ".$submission->submission_reference."\n".route('forms.submissions.show', $submission)
                    : 'Your submission was received. Reference: '.$submission->submission_reference;
                Mail::raw($body, fn ($message) => $message->to($delivery->recipient)->subject($subject));
                DB::table('form_deliveries')->where('id', $this->deliveryId)->update(['status' => 'sent', 'updated_at' => now()]);
            });
        } catch (\Throwable $e) {
            // Do not retry an ambiguous SMTP outcome automatically.
            DB::table('form_deliveries')->where('id', $this->deliveryId)->update(['status' => 'uncertain', 'updated_at' => now()]);
        }
    }
}
