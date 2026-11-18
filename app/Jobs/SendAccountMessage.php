<?php

namespace App\Jobs;

use App\Models\User;
use App\Notifications\StaffMessage;
use App\Services\EmailReservations;
use App\Support\SecureMail;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class SendAccountMessage implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $userId, public string $kind, public string $versionHash)
    {
        $this->afterCommit();
    }

    public function handle(): void
    {
        try {
            $user = User::find($this->userId);
            if (! $user || ! hash_equals(hash('sha256', $user->auth_version), $this->versionHash)) {
                return;
            }
            SecureMail::check();
            if ($this->kind === 'verify-email') {
                if (! EmailReservations::active($user)) {
                    return;
                }
                $link = SecureMail::urls()->temporarySignedRoute('staff.email.verify', $user->pending_email_expires_at, ['hash' => hash('sha256', $user->pending_email), 'version' => $this->versionHash]);
                Notification::route('mail', $user->pending_email)->notify(new StaffMessage('verify-email', $link, $user->pending_email_expires_at));
            } else {
                $user->notify(new StaffMessage($this->kind));
            }
        } catch (\Throwable $error) {
            if (config('queue.default') === 'sync') {
                Log::warning('Account security mail failed.', ['user_id' => $this->userId]);

                return;
            }
            throw new \RuntimeException('Account security mail delivery failed.');
        }
    }
}
