<?php

namespace App\Services;

use App\Models\User;
use App\Security\Rbac;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;

final class AuthenticationActivity
{
    public function login(Login $event): void
    {
        try {
            Rbac::mutate(function () use ($event) {
                $user = User::whereKey($event->user->id)->lockForUpdate()->first();
                if (! $user || ! $user->is_active || ! hash_equals((string) $user->auth_version, (string) $event->user->auth_version)) {
                    Rbac::audit('auth.login_denied', 'authentication', [], $event->user->id);

                    return;
                }
                $user->forceFill(['last_login_at' => now()])->save();
                Rbac::audit('auth.login_succeeded', 'user:'.$user->id, ['remembered' => $event->remember], $user->id);
            });
        } catch (Throwable $e) {
            Auth::guard($event->guard)->logout();
            if (request()->hasSession()) {
                request()->session()->invalidate();
                request()->session()->regenerateToken();
            }
            throw $e;
        }
    }

    public function failed(Failed $event): void
    {
        DB::transaction(fn () => Rbac::audit('auth.login_failed', $event->user ? 'user:'.$event->user->id : 'authentication', ['identifier_hash' => hash('sha256', strtolower(substr((string) ($event->credentials['email'] ?? ''), 0, 255)))]));
    }
}
