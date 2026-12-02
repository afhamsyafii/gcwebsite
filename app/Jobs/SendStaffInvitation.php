<?php

namespace App\Jobs;

use App\Models\StaffInvitation;
use App\Notifications\StaffMessage;
use App\Security\Rbac;
use App\Support\SecureMail;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

class SendStaffInvitation implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 30;

    public function __construct(public int $invitationId, #[\SensitiveParameter] protected string $token, public bool $reminder = false)
    {
        $this->afterCommit();
    }

    public function handle(): void
    {
        try {
            $invite = Rbac::mutate(fn () => $this->currentDelivery());
            if (! $invite) {
                return;
            }

            SecureMail::check();
            // URI fragments are not sent to HTTP servers, access logs or referrers.
            $link = SecureMail::urls()->route('staff.invitation.form', $invite).'#token='.$this->token;
            Notification::route('mail', $invite->email)->notify(new StaffMessage($this->reminder ? 'reminder' : 'invitation', $link));

            Rbac::mutate(function () {
                $invite = $this->currentDelivery();
                if (! $invite) {
                    return;
                }

                $invite->forceFill(['last_sent_at' => now(), 'delivery_failed_at' => null])->save();
                Rbac::audit('invitation.sent', 'invitation:'.$invite->id, ['transport_accepted' => true], $invite->issuer_id);
            });
        } catch (Throwable $error) {
            // Transport exceptions may contain message bodies or credential links.
            if (config('queue.default') === 'sync') {
                $this->failed(null);
                Log::warning('Staff invitation mail failed.', ['invitation_id' => $this->invitationId]);

                return;
            }
            throw new \RuntimeException('Staff invitation delivery failed.');
        }
    }

    public function failed(?Throwable $error): void
    {
        Rbac::mutate(function () {
            $invite = $this->currentDelivery();
            if ($invite) {
                $invite->forceFill(['delivery_failed_at' => now()])->save();
                Rbac::audit('invitation.delivery_failed', 'invitation:'.$invite->id, [], $invite->issuer_id);
            }
        });
    }

    private function currentDelivery(): ?StaffInvitation
    {
        $invite = StaffInvitation::whereKey($this->invitationId)->lockForUpdate()->first();

        return $invite && $invite->pending() && $invite->last_sent_at === null && hash_equals($invite->token_hash, hash('sha256', $this->token))
            ? $invite : null;
    }
}
