<?php

namespace App\Console\Commands;

use App\Jobs\ProcessPasswordRecovery;
use App\Services\Queues\WorkerDeployment;
use App\Support\SecureMail;
use Illuminate\Console\Command;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Support\ConfigurationUrlParser;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

final class DeployPreflight extends Command
{
    protected $signature = 'deploy:preflight';

    protected $description = 'Report read-only deployment configuration and platform checks';

    private bool $failed = false;

    public function handle(): int
    {
        $this->failed = false;
        $errors = WorkerDeployment::configurationErrors();
        foreach ($errors as $error) {
            $this->result('FAIL', $error);
        }
        if ($errors === []) {
            $this->result('PASS', 'Database queue routing, reservation timeout and worker profile ('.WorkerDeployment::mode().').');
        }

        $this->platform();
        $this->database();
        $this->cacheStore();
        $this->application();
        $this->mail();
        $this->result('UNVERIFIED', 'Worker liveness, host process limits, shared filesystem identity and SMTP delivery require operator evidence.');

        if (WorkerDeployment::mode() === WorkerDeployment::SCHEDULER) {
            $this->check(function_exists('proc_open'), 'PHP subprocess creation is available.',
                'Enable proc_open for Laravel Scheduler subprocesses or use Supervisor.');
            $this->result('WARN', 'Scheduler is experimental. Verify one cron host, sub-minute subprocess execution and recovery latency before approval.');
        }

        return $this->failed ? self::FAILURE : self::SUCCESS;
    }

    private function platform(): void
    {
        $php = PHP_VERSION_ID >= 80200 && PHP_VERSION_ID < 90000 && is_file(base_path('vendor/composer/platform_check.php'));
        $this->check($php, 'PHP satisfies the application range and loaded Composer runtime checks.', 'Install locked Composer dependencies under supported PHP 8.2 or newer in the PHP 8 series.');

        try {
            $lock = json_decode(@file_get_contents(base_path('composer.lock')), true, flags: JSON_THROW_ON_ERROR);
            $requirements = $lock['platform'];
            foreach ($lock['packages'] as $package) {
                $requirements += $package['require'] ?? [];
            }
            $extensions = ['curl', 'pdo', 'zip'];
            foreach (array_keys($requirements) as $requirement) {
                if (str_starts_with($requirement, 'ext-')) {
                    $extensions[] = substr($requirement, 4);
                }
            }
            $missing = array_diff(array_unique($extensions), array_map(strtolower(...), get_loaded_extensions()));
            $this->check($missing === [], 'Locked production and runtime extensions are loaded.', 'Enable required PHP CLI extensions: '.implode(', ', $missing).'.');
        } catch (Throwable) {
            $this->result('FAIL', 'Read the committed composer.lock from a complete release.');
        }

        $this->check(WorkerDeployment::supportsWorkers() && posix_geteuid() !== 0,
            'Non-root Linux CLI has PCNTL, POSIX and flock.', 'Use a non-root Linux CLI with PCNTL, POSIX and flock.');
    }

    private function database(): void
    {
        try {
            $database = DB::connection();
            $database->getPdo();
            $database->getReadPdo();
            $this->result('PASS', 'Application database is reachable using the configured PDO driver.');

            $this->check($database->getSchemaBuilder()->hasColumns(config('queue.connections.database.table'),
                ['id', 'queue', 'payload', 'attempts', 'reserved_at', 'available_at', 'created_at']),
                'Database queue table is ready.', 'Apply the reviewed jobs-table migration or fix DB_QUEUE_TABLE.');

            $failedReady = config('queue.failed.driver') === 'database-uuids'
                && DB::connection(config('queue.failed.database'))->getSchemaBuilder()->hasColumns(config('queue.failed.table'),
                    ['uuid', 'connection', 'queue', 'payload', 'exception', 'failed_at']);
            $this->check($failedReady, 'Database UUID failed-job store is ready.', 'Use QUEUE_FAILED_DRIVER=database-uuids and apply the reviewed failed_jobs migration.');

            $repository = app('migration.repository');
            $migrator = app('migrator');
            $pending = ! $repository->repositoryExists() || array_diff(
                array_keys($migrator->getMigrationFiles([...$migrator->paths(), database_path('migrations')])),
                $repository->getRan()
            ) !== [];
            $this->check(! $pending, 'No release migrations are pending.', 'Review and apply pending release migrations to the intended database before starting workers.');
        } catch (Throwable) {
            $this->result('FAIL', 'Database or migration metadata could not be read. Check PDO, connectivity, permissions and queue configuration.');
        }
    }

    private function cacheStore(): void
    {
        try {
            $name = config('cache.default');
            $driver = config('cache.stores.'.$name.'.driver');
            $persistent = in_array($driver, ['database', 'file', 'redis', 'memcached', 'dynamodb'], true)
                && Cache::store()->getStore() instanceof LockProvider;
            if ($persistent && $driver === 'database') {
                $store = config('cache.stores.'.$name);
                $persistent = DB::connection($store['connection'])->getSchemaBuilder()->hasTable($store['table'])
                    && DB::connection($store['lock_connection'] ?? $store['connection'])->getSchemaBuilder()->hasTable($store['lock_table'] ?? 'cache_locks');
            }
            if ($persistent && $driver === 'file') {
                $persistent = WorkerDeployment::privateDirectory(config('cache.stores.'.$name.'.path')) !== null;
            }
            $this->check($persistent, 'Configured restart and scheduler cache uses a persistent lock-capable store.',
                'Use a persistent lock-capable CACHE_STORE with its storage ready (database recommended).');
        } catch (Throwable) {
            $this->result('FAIL', 'Persistent cache metadata could not be checked. Review CACHE_STORE and its permissions.');
        }
    }

    private function application(): void
    {
        $this->check(WorkerDeployment::privateDirectory(config('filesystems.disks.local.root')) !== null,
            'Application private disk directory is writable.', 'Provision the existing private disk directory outside the public root.');
        $this->check(WorkerDeployment::lockDirectory() !== null, 'Worker lock directory is private and writable.',
            'Set QUEUE_WORKER_LOCK_DIRECTORY to an existing writable directory outside the public root.');
        $this->check(WorkerDeployment::privateDirectory(storage_path('logs')) !== null, 'Private log directory is writable.',
            'Provision a private writable storage/logs directory for application and scheduled worker diagnostics.');

        try {
            app('encrypter');
            $this->result('PASS', 'Application encryption key loaded successfully.');
        } catch (Throwable) {
            $this->result('FAIL', 'Restore the existing valid application key or provision a key for a new installation.');
        }

        $production = app()->isProduction();
        $this->check(! $production || ! config('app.debug'), 'Production debug safety check passed.', 'Set APP_DEBUG=false in production.');
        try {
            SecureMail::urls();
            $this->result('PASS', 'Application URL meets security link requirements.');
        } catch (Throwable) {
            $this->result('FAIL', 'Set APP_URL to the trusted canonical URL with HTTPS in production.');
        }

        try {
            $root = public_path('build');
            $manifest = json_decode(@file_get_contents($root.'/manifest.json'), true, flags: JSON_THROW_ON_ERROR);
            $valid = is_array($manifest) && $manifest !== [];
            foreach ($manifest as $entry) {
                foreach ([$entry['file'] ?? '', ...($entry['css'] ?? []), ...($entry['assets'] ?? [])] as $file) {
                    $valid = $valid && str_starts_with($file, 'assets/') && ! str_contains($file, '..') && is_file($root.'/'.$file);
                }
            }
            $this->check($valid, 'Vite manifest and referenced assets are present.', 'Deploy public/build with the matching Vite manifest and assets.');
        } catch (Throwable) {
            $this->result('FAIL', 'Deploy the readable Vite manifest and matching production assets.');
        }
    }

    private function mail(): void
    {
        try {
            SecureMail::check();
            $this->check($this->validMailer(config('mail.driver') ?: config('mail.default')),
                'Configured security mail transport and applicable SMTP timeout passed static checks.',
                'Choose a non-logging supported mail transport. For SMTP use a timeout below 30 seconds (15 recommended).');
            if (config('mail.default') === 'array' && ! app()->isProduction()) {
                $this->result('WARN', 'The array mailer captures test messages without delivering them.');
            }
        } catch (Throwable) {
            $this->result('FAIL', 'Review the security mail transport for logging, invalid configuration or cycles.');
        }
    }

    private function validMailer(mixed $name, array $seen = []): bool
    {
        if (! is_string($name) || in_array($name, $seen, true)) {
            return false;
        }

        $mailer = config('mail.driver') ? config('mail') : config('mail.mailers.'.$name);
        if (! is_array($mailer)) {
            return false;
        }
        if (isset($mailer['url'])) {
            $mailer = (new ConfigurationUrlParser)->parseConfiguration($mailer);
            $mailer['transport'] = $mailer['driver'] ?? null;
        }
        $transport = $mailer['transport'] ?? $mailer['driver'] ?? null;
        if (in_array($transport, ['failover', 'roundrobin'], true)) {
            $children = $mailer['mailers'] ?? [];

            if (! is_array($children) || $children === []) {
                return false;
            }
            foreach ($children as $child) {
                if (! $this->validMailer($child, [...$seen, $name])) {
                    return false;
                }
            }

            return true;
        }

        if ($transport === 'smtp') {
            $timeout = $mailer['timeout'] ?? null;

            return is_numeric($timeout) && (float) $timeout > 0 && (float) $timeout < ProcessPasswordRecovery::TIMEOUT;
        }

        return in_array($transport, ['ses', 'ses-v2', 'postmark', 'resend', 'sendmail'], true)
            || ($transport === 'array' && ! app()->isProduction());
    }

    private function check(bool $condition, string $pass, string $fail): void
    {
        $this->result($condition ? 'PASS' : 'FAIL', $condition ? $pass : $fail);
    }

    private function result(string $status, string $message): void
    {
        $this->line($status.' '.$message);
        $this->failed = $this->failed || $status === 'FAIL';
    }
}
