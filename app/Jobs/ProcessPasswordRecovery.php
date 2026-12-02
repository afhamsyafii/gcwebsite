<?php

namespace App\Jobs;

use App\Services\Auth\PasswordRecovery;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use RuntimeException;
use Throwable;

final class ProcessPasswordRecovery implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public const QUEUE = 'password-recovery';

    public const TIMEOUT = 30;

    public const LIFETIME = 120;

    public int $tries = 1;

    public int $timeout = self::TIMEOUT;

    public bool $failOnTimeout = true;

    public function __construct(public int $userId, public string $fingerprint, public int $admittedAt)
    {
        $this->beforeCommit();
    }

    public function handle(PasswordRecovery $recovery): void
    {
        try {
            $recovery->process($this);
        } catch (Throwable) {
            // Failed-job records and worker logs must never include SMTP diagnostics or SQL bindings.
            throw new RuntimeException('Password recovery processing failed.');
        }
    }

    public function isExpired(): bool
    {
        $age = now()->timestamp - $this->admittedAt;

        return $age < 0 || $age >= self::LIFETIME;
    }
}
