<?php

namespace App\Services;

use App\Jobs\SendAccountMessage;
use App\Models\User;
use App\Security\Rbac;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final class StaffLifecycle
{
    public function status(User $actor, string $version, User $target, string $status): void
    {
        Rbac::mutate(function () use ($actor, $version, $target, $status) {
            $actor = Rbac::actor($actor, $version);
            $target = User::whereKey($target->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('update', $target);
            abort_if($actor->id === $target->id, 403, 'Use another authorized administrator for lifecycle changes.');
            abort_unless(in_array($status, ['active', 'inactive', 'suspended'], true), 422);
            $before = ['status' => $target->account_status, 'cms_access' => $target->is_admin, 'managed' => $target->rbac_managed];
            $target->forceFill(['is_active' => $status === 'active', 'suspended_at' => $status === 'suspended' ? now() : null]);
            // A legacy latch must never re-enable broad fallback on reactivation.
            if ($target->is_admin && ! $target->rbac_managed) {
                $target->rbac_managed = true;
            }
            $target->save();
            Rbac::revoke($target);
            Rbac::audit('user.'.$status, 'user:'.$target->id, ['before' => $before, 'after' => ['status' => $target->account_status, 'cms_access' => $target->is_admin, 'managed' => $target->rbac_managed]], $actor->id);
            if ($status !== 'inactive') {
                StaffMail::schedule(new SendAccountMessage($target->id, $status === 'active' ? 'activated' : 'suspended', hash('sha256', $target->auth_version)));
            }
        });
    }

    public function otherSessions(User $snapshot, string $version, #[\SensitiveParameter] string $password): User
    {
        return Rbac::mutate(function () use ($snapshot, $version, $password) {
            $user = Rbac::actor($snapshot, $version);
            if (! Hash::check($password, $user->password)) {
                throw ValidationException::withMessages(['current_password' => 'The password is incorrect.']);
            }
            Rbac::revoke($user);
            Rbac::audit('user.other_sessions_revoked', 'user:'.$user->id, [], $user->id);

            return $user;
        });
    }

    public function verifyEmail(User $snapshot, string $version, string $hash, string $nonceHash): User
    {
        return Rbac::mutate(function () use ($snapshot, $version, $hash, $nonceHash) {
            $user = Rbac::actor($snapshot, $version);
            abort_unless(EmailReservations::active($user) && hash_equals(hash('sha256', $user->pending_email), $hash) && hash_equals(hash('sha256', $user->auth_version), $nonceHash), 403);
            app(UserAccounts::class)->assertEmailAvailable($user->pending_email, $user->id);
            $user->forceFill(['email' => $user->pending_email, 'pending_email' => null, 'pending_email_expires_at' => null, 'email_verified_at' => now()])->save();
            Rbac::audit('user.email_verified', 'user:'.$user->id, ['email_changed' => true], $user->id);

            return $user;
        });
    }
}
