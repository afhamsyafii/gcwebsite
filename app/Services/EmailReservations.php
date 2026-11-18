<?php

namespace App\Services;

use App\Models\User;
use App\Security\Rbac;
use Illuminate\Support\Str;

final class EmailReservations
{
    public static function active(User $user): bool
    {
        return $user->pending_email !== null && $user->pending_email_expires_at?->isFuture();
    }

    // Caller holds the security mutex and a fresh account row. Saving rotates
    // auth_version even on renewal of the same address, invalidating older links.
    public function stage(User $user, string $email): void
    {
        Rbac::assertMutation();
        app(UserAccounts::class)->assertEmailAvailable($email, $user->id);
        $user->forceFill(['pending_email' => $email, 'pending_email_expires_at' => now()->addHour()]);
    }

    public function clear(User $user, string $event, ?int $actorId = null): void
    {
        Rbac::assertMutation();
        $user->forceFill(['pending_email' => null, 'pending_email_expires_at' => null])->save();
        Rbac::audit($event, 'user:'.$user->id, [], $actorId);
    }

    // The caller first authenticates/locks this actor under Rbac::mutate. Keep
    // the locally rotated epoch on that same instance, rather than silently
    // adopting an arbitrary fresh epoch after cleanup through another instance.
    public function releaseExpiredFor(User $user, string $email, ?int $actorId = null): void
    {
        Rbac::assertMutation();
        if ($user->pending_email !== null && Str::lower($user->pending_email) === $email && ! self::active($user)) {
            $this->clear($user, 'user.email_reservation_expired', $actorId);
        }
    }

    public function expire(?string $email = null, ?int $exceptUser = null): int
    {
        return Rbac::mutate(function () use ($email, $exceptUser) {
            $expired = User::whereNotNull('pending_email')
                ->where(fn ($q) => $q->whereNull('pending_email_expires_at')->orWhere('pending_email_expires_at', '<=', now()))
                ->when($email, fn ($q) => $q->whereRaw('LOWER(pending_email) = ?', [$email]))
                ->when($exceptUser, fn ($q) => $q->whereKeyNot($exceptUser))
                ->orderBy('id')->lockForUpdate()->get();
            foreach ($expired as $user) {
                // Query and update share the mutex and row lock: a renewed or
                // confirmed request cannot be cleared from an old snapshot.
                $this->clear($user, 'user.email_reservation_expired');
            }

            return $expired->count();
        });
    }
}
