<?php

namespace App\Jobs;

use App\Models\CustomForm;
use App\Models\FormDelivery;
use App\Models\FormSubmission;
use App\Models\User;
use App\Security\Rbac;
use App\Support\SecureMail;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;

class SendFormDelivery implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 60;

    public function __construct(public int $deliveryId) {}

    private function locked(): ?array
    {
        $delivery = FormDelivery::find($this->deliveryId);
        if (! $delivery) {
            return null;
        }
        $initial = FormSubmission::find($delivery->form_submission_id);
        if (! $initial) {
            return null;
        }
        CustomForm::withTrashed()->whereKey($initial->form_id)->lockForUpdate()->firstOrFail();
        $submission = FormSubmission::whereKey($initial->id)->lockForUpdate()->firstOrFail();
        $delivery = FormDelivery::whereKey($this->deliveryId)->lockForUpdate()->first();

        return $delivery ? [$delivery, $submission] : null;
    }

    public function handle(): void
    {
        try {
            SecureMail::check();
            $claimed = Rbac::mutate(function () {
                $pair = $this->locked();
                if (! $pair) {
                    return false;
                }[$d,$s] = $pair;
                if ($d->status !== 'pending') {
                    return false;
                }
                if ($s->anonymized_at || $s->anonymization_pending_at) {
                    $d->delete();

                    return false;
                }
                if ($d->kind === 'admin') {
                    $user = User::find($d->recipient_user_id);
                    if (! $user || $user->email !== $d->recipient || ! Gate::forUser($user)->allows('admin') || ! Gate::forUser($user)->allows('submissions.view')) {
                        $d->status = 'cancelled';
                        $d->save();

                        return false;
                    }
                }
                $d->status = 'sending';
                $d->save();

                return true;
            });
            if (! $claimed) {
                return;
            }
            Rbac::mutate(function () {
                $pair = $this->locked();
                if (! $pair) {
                    return;
                }[$d,$s] = $pair;
                if ($d->status !== 'sending') {
                    return;
                }
                if ($s->anonymized_at || $s->anonymization_pending_at) {
                    $d->delete();

                    return;
                }
                if ($d->kind === 'admin') {
                    $user = User::find($d->recipient_user_id);
                    if (! $user || $user->email !== $d->recipient || ! Gate::forUser($user)->allows('admin') || ! Gate::forUser($user)->allows('submissions.view')) {
                        $d->status = 'cancelled';
                        $d->save();

                        return;
                    }
                }
                // Serialize transport with purge/revocation; no visitor values or files enter email.
                Mail::raw($d->message, fn ($mail) => $mail->from(config('mail.from.address'), 'Gold-Cheers')->to($d->recipient)->subject($d->subject));
                $d->status = 'sent';
                $d->save();
            });
        } catch (\Throwable) {
            // A durable claim survives rollback/crash. Never automatically resend an ambiguous outcome.
            try {
                FormDelivery::whereKey($this->deliveryId)->where('status', 'pending')->increment('dispatch_failures');
                FormDelivery::whereKey($this->deliveryId)->where('status', 'sending')->update(['status' => 'uncertain']);
            } catch (\Throwable) {
            }
        }
    }
}
