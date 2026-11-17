<?php

namespace App\Providers;

use App\Models\User;
use App\Policies\UserPolicy;
use App\Security\Rbac;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Events\PermissionAttached;
use Spatie\Permission\Events\PermissionDetached;
use Spatie\Permission\Events\RoleAttached;
use Spatie\Permission\Events\RoleDetached;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(Login::class, function ($event) {
            if (request()->hasSession()) {
                request()->session()->put('auth_version', (string) $event->user->auth_version);
            }
        });
        Gate::define('admin', fn (User $user) => $user->is_admin === true && $user->is_active === true && Rbac::available());
        Gate::policy(User::class, UserPolicy::class);
        foreach (Rbac::catalog() as $permission) {
            Gate::define($permission, fn (User $user) => Rbac::allows($user, $permission));
        }
        foreach ([RoleAttached::class, RoleDetached::class, PermissionAttached::class, PermissionDetached::class] as $event) {
            Event::listen($event, fn ($event) => Rbac::membershipEvent($event));
        }
    }
}
