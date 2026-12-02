<?php

namespace App\Services\Auth;

use App\Jobs\ProcessPasswordRecovery;
use App\Models\User;
use App\Security\Rbac;
use App\Services\Forms\CaptchaScope;
use App\Services\Forms\Recaptcha;
use Illuminate\Auth\Events\PasswordResetLinkSent;
use Illuminate\Auth\Passwords\DatabaseTokenRepository;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Queue\DatabaseQueue;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use SensitiveParameter;

final class PasswordRecovery
{
    private const MAX_JOBS = 250;

    public function admit(#[SensitiveParameter] string $email, Recaptcha $captcha, #[SensitiveParameter] ?string $stamp): bool
    {
        $connection = config('queue.default');
        if (config("queue.connections.{$connection}.driver") !== 'database'
            || config("queue.connections.{$connection}.retry_after") <= ProcessPasswordRecovery::TIMEOUT) {
            return false;
        }

        $queue = Queue::connection($connection);
        if (! $queue instanceof DatabaseQueue || $queue->getDatabase() !== DB::connection() || ! app()->bound(Encrypter::class)) {
            return false;
        }

        return DB::transaction(function () use ($email, $captcha, $stamp, $queue) {
            // Always serialize the cap check, including before a CAPTCHA settings row exists.
            // Match the RBAC-then-CAPTCHA lock order used by settings and password updates.
            Rbac::lock();
            $captcha->assertCurrent(CaptchaScope::ForgotPassword, $stamp);

            if ($queue->size(ProcessPasswordRecovery::QUEUE) >= self::MAX_JOBS) {
                return false;
            }

            $user = User::where('email', $email)->first(['id', 'email', 'auth_version']);
            $job = new ProcessPasswordRecovery($user?->id ?? 0, $this->fingerprint($user), now()->timestamp);
            $queue->push($job, queue: ProcessPasswordRecovery::QUEUE);

            return true;
        });
    }

    public function process(ProcessPasswordRecovery $job): void
    {
        if ($job->userId === 0 || $job->isExpired()) {
            return;
        }

        $broker = Password::broker();
        $tokens = $broker->getRepository();
        if (! $tokens instanceof DatabaseTokenRepository || $tokens->getConnection() !== DB::connection()) {
            throw new RuntimeException('Password recovery requires a transactional token repository.');
        }

        $table = config('auth.passwords.'.config('auth.defaults.passwords').'.table');
        $token = DB::transaction(function () use ($job, $tokens, $table) {
            Rbac::lock();
            $user = User::whereKey($job->userId)->lockForUpdate()->first();
            if (! $this->eligible($user, $job) || $tokens->recentlyCreatedToken($user)) {
                return null;
            }

            // A queued request admitted before a newer token must never replace it, even after the throttle.
            $created = DB::table($table)->where('email', $user->getEmailForPasswordReset())->value('created_at');
            if ($created !== null && Carbon::parse($created)->timestamp >= $job->admittedAt) {
                return null;
            }

            return $tokens->create($user);
        });

        if ($token === null) {
            return;
        }

        $user = $this->recipient($job, $tokens, $token);
        if ($user !== null) {
            $user->sendPasswordResetNotification($token);
            event(new PasswordResetLinkSent($user));
        }
    }

    private function recipient(ProcessPasswordRecovery $job, DatabaseTokenRepository $tokens, #[SensitiveParameter] string $token): ?User
    {
        // Read both from the primary. No transaction is held at SMTP entry.
        return DB::transaction(function () use ($job, $tokens, $token) {
            $user = User::find($job->userId);

            return $this->eligible($user, $job) && $tokens->exists($user, $token) ? $user : null;
        });
    }

    private function eligible(?User $user, ProcessPasswordRecovery $job): bool
    {
        return $user !== null && $user->is_active && $user->suspended_at === null && ! $job->isExpired()
            && hash_equals($job->fingerprint, $this->fingerprint($user));
    }

    private function fingerprint(?User $user): string
    {
        return hash('sha256', ($user?->auth_version ?? str_repeat('0', 64)).':'.($user?->email ?? ''));
    }
}
