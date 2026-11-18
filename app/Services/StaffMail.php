<?php

namespace App\Services;

use App\Jobs\SendAccountMessage;
use App\Jobs\SendStaffInvitation;
use App\Security\Rbac;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

final class StaffMail
{
    public static function schedule(SendAccountMessage|SendStaffInvitation $job): void
    {
        DB::afterCommit(function () use ($job) {
            try {
                // Dispatch explicitly: PendingDispatch destruction must not throw
                // outside this boundary after the security transaction committed.
                app(Dispatcher::class)->dispatch($job);
            } catch (Throwable) {
                $subject = $job instanceof SendStaffInvitation ? 'invitation:'.$job->invitationId : 'user:'.$job->userId;
                $kind = $job instanceof SendStaffInvitation ? 'invitation' : $job->kind;
                try {
                    Rbac::mutate(function () use ($job, $subject, $kind) {
                        if ($job instanceof SendStaffInvitation) {
                            $job->failed(null); // Rechecks current token/state, never alters accepted state.
                        }
                        Rbac::audit('mail.queue_failed', $subject, ['kind' => $kind]);
                    });
                } catch (Throwable) {
                    // If the database is unavailable, sanitized operational logs
                    // are the fallback. Never serialize the exception or job.
                }
                try {
                    Log::warning('Staff mail could not be queued; reconcile delivery.', ['subject' => $subject, 'kind' => $kind]);
                } catch (Throwable) {
                    // Neither a failed logger nor queue can undo a committed account.
                }
            }
        });
    }
}
