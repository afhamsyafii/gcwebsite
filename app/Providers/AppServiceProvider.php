<?php

namespace App\Providers;

use App\Models\User;
use App\Policies\UserPolicy;
use App\Security\Rbac;
use App\Services\AuthenticationActivity;
use App\Services\Forms\Recaptcha;
use App\Support\SecureMail;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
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
        $this->app->scoped(Recaptcha::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ResetPassword::toMailUsing(function ($notifiable, $token) {
            return (new MailMessage)
                ->subject('Reset your Gold-Cheers password')
                ->greeting('Hello from Gold-Cheers')
                ->line('A password reset was requested for your account.')
                ->action('Reset password', SecureMail::urls()->route('password.reset', ['token' => $token, 'email' => $notifiable->getEmailForPasswordReset()]))
                ->line('This private link expires in '.config('auth.passwords.'.config('auth.defaults.passwords').'.expire').' minutes. If you did not request it, no action is required.');
        });
        Event::listen(Login::class, function ($event) {
            if (request()->hasSession()) {
                request()->session()->put('auth_version', (string) $event->user->auth_version);
            }
        });
        Event::listen(Login::class, fn ($event) => app(AuthenticationActivity::class)->login($event));
        Event::listen(Failed::class, fn ($event) => app(AuthenticationActivity::class)->failed($event));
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
