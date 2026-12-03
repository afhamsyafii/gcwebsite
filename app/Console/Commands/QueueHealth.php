<?php

namespace App\Console\Commands;

use App\Jobs\ProcessPasswordRecovery;
use App\Services\Auth\PasswordRecovery;
use App\Services\Queues\WorkerDeployment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

final class QueueHealth extends Command
{
    protected $signature = 'queues:health';

    protected $description = 'Report aggregate database queue backlog and expiry risk without reading payloads';

    public function handle(): int
    {
        $errors = WorkerDeployment::configurationErrors();
        if ($errors !== []) {
            foreach ($errors as $error) {
                $this->error('FAIL '.$error);
            }

            return self::FAILURE;
        }

        $severity = 0;
        try {
            $now = now()->timestamp;
            foreach (WorkerDeployment::lanes() as $lane) {
                $report = $this->metrics($lane, $now);
                $current = $this->severity($lane, $report);
                $severity = max($severity, $current);
                $this->line(sprintf('%s %s pending=%d reserved=%d delayed=%d oldest_pending_seconds=%d failed=%d stale_reservations=%d expired_pending=%d',
                    ['PASS', 'WARN', 'FAIL'][$current], $lane, $report['pending'], $report['reserved'], $report['delayed'],
                    $report['age'], $report['failed'], $report['stale'], $report['expired']));
            }
        } catch (Throwable) {
            $this->error('FAIL Queue metrics unavailable. Check the database and failed-job store.');

            return self::FAILURE;
        }

        $this->line('UNVERIFIED Worker liveness and successful delivery require independent host evidence.');

        return [self::SUCCESS, self::INVALID, self::FAILURE][$severity];
    }

    private function metrics(string $lane, int $now): array
    {
        $name = WorkerDeployment::queue($lane);
        $row = DB::table(config('queue.connections.database.table'))->where('queue', $name)
            ->selectRaw('
                COUNT(*) AS total,
                SUM(CASE WHEN reserved_at IS NULL AND available_at <= ? THEN 1 ELSE 0 END) AS pending,
                SUM(CASE WHEN reserved_at IS NOT NULL THEN 1 ELSE 0 END) AS reserved,
                SUM(CASE WHEN reserved_at <= ? THEN 1 ELSE 0 END) AS stale,
                SUM(CASE WHEN reserved_at IS NULL AND available_at <= ? AND created_at <= ? THEN 1 ELSE 0 END) AS expired,
                MIN(CASE WHEN reserved_at IS NULL AND available_at <= ? THEN created_at END) AS oldest
            ', [$now, $now - config('queue.connections.database.retry_after'), $now, $now - ProcessPasswordRecovery::LIFETIME, $now])
            ->first();

        if (config('queue.failed.driver') !== 'database-uuids') {
            throw new \RuntimeException('The failed-job store must use database UUIDs.');
        }

        return [
            'total' => (int) $row->total,
            'pending' => (int) $row->pending,
            'reserved' => (int) $row->reserved,
            'delayed' => (int) $row->total - (int) $row->pending - (int) $row->reserved,
            'age' => $row->oldest === null ? 0 : max(0, $now - (int) $row->oldest),
            'stale' => (int) $row->stale,
            'expired' => $lane === ProcessPasswordRecovery::QUEUE ? (int) $row->expired : 0,
            'failed' => DB::connection(config('queue.failed.database'))->table(config('queue.failed.table'))
                ->where('connection', 'database')->where('queue', $name)->count(),
        ];
    }

    private function severity(string $lane, array $report): int
    {
        $recovery = $lane === ProcessPasswordRecovery::QUEUE;
        if ($report['age'] >= ($recovery ? 90 : 900) || ($recovery && $report['total'] >= PasswordRecovery::MAX_JOBS)) {
            return 2;
        }

        return (int) ($report['age'] >= ($recovery ? 60 : 300) || $report['stale'] > 0 || $report['failed'] > 0
            || ($recovery && $report['total'] >= 200));
    }
}
