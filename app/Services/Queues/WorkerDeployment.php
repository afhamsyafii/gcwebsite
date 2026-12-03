<?php

namespace App\Services\Queues;

use App\Jobs\ProcessPasswordRecovery;

final class WorkerDeployment
{
    public const SUPERVISOR = 'supervisor';

    public const SCHEDULER = 'scheduler';

    public const DEFAULT_LANE = 'default';

    public const DEFAULT_TIMEOUT = 60;

    public static function mode(): mixed
    {
        return config('queue.worker.mode', self::SUPERVISOR);
    }

    public static function lanes(): array
    {
        return [self::DEFAULT_LANE, ProcessPasswordRecovery::QUEUE];
    }

    public static function queue(string $lane): string
    {
        return $lane === self::DEFAULT_LANE ? config('queue.connections.database.queue') : ProcessPasswordRecovery::QUEUE;
    }

    public static function configurationErrors(): array
    {
        $errors = [];
        if (! in_array(self::mode(), [self::SUPERVISOR, self::SCHEDULER], true)) {
            $errors[] = 'Set QUEUE_WORKER_MODE to supervisor or scheduler.';
        }

        if (config('queue.default') !== 'database' || config('queue.connections.database.driver') !== 'database') {
            $errors[] = 'Set QUEUE_CONNECTION=database and keep the database queue driver.';
        }

        $connection = config('queue.connections.database.connection');
        if ($connection !== null && $connection !== '' && $connection !== config('database.default')) {
            $errors[] = 'Leave DB_QUEUE_CONNECTION unset or set it to the application database connection.';
        }

        $name = config('queue.connections.database.queue');
        if (! is_string($name) || ! preg_match('/\A[A-Za-z0-9][A-Za-z0-9_-]{0,63}\z/', $name) || strcasecmp($name, ProcessPasswordRecovery::QUEUE) === 0) {
            $errors[] = 'Use a simple DB_QUEUE name distinct from password-recovery.';
        }

        if (! is_int(config('queue.connections.database.retry_after')) || config('queue.connections.database.retry_after') <= self::DEFAULT_TIMEOUT) {
            $errors[] = 'Set DB_QUEUE_RETRY_AFTER above 60 seconds (90 recommended).';
        }

        return $errors;
    }

    public static function supportsWorkers(): bool
    {
        return PHP_OS_FAMILY === 'Linux' && function_exists('pcntl_alarm') && function_exists('pcntl_signal')
            && function_exists('pcntl_async_signals') && function_exists('posix_geteuid') && function_exists('flock');
    }

    public static function privateDirectory(mixed $path): ?string
    {
        if (! is_string($path) || $path === '' || ! str_starts_with($path, DIRECTORY_SEPARATOR) || str_contains($path, "\0")) {
            return null;
        }

        $target = realpath($path);
        $public = realpath(public_path());
        if ($target === false || $public === false || $target === DIRECTORY_SEPARATOR || $target === $public
            || str_starts_with($target, $public.DIRECTORY_SEPARATOR) || ! is_dir($target) || ! is_writable($target)) {
            return null;
        }

        return $target;
    }

    public static function lockDirectory(): ?string
    {
        return self::privateDirectory(config('queue.worker.lock_directory') ?? storage_path('framework'));
    }

    public static function arguments(string $lane, string $mode): array
    {
        $default = $lane === self::DEFAULT_LANE;
        $arguments = [
            'connection' => 'database',
            '--queue' => self::queue($lane),
            '--sleep' => 1,
            '--tries' => $default ? 3 : 1,
            '--timeout' => $default ? self::DEFAULT_TIMEOUT : ProcessPasswordRecovery::TIMEOUT,
            '--max-time' => 3600,
        ];

        if ($mode === self::SCHEDULER) {
            $arguments['--max-time'] = 12;
            $arguments['--max-jobs'] = 16;
            $arguments['--stop-when-empty'] = true;
        }

        return $arguments;
    }
}
