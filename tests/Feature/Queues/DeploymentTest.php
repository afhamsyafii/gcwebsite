<?php

use App\Jobs\ProcessPasswordRecovery;
use App\Jobs\SendAccountMessage;
use App\Jobs\SendContactNotification;
use App\Jobs\SendFormDelivery;
use App\Jobs\SendStaffInvitation;
use App\Services\Queues\WorkerDeployment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

beforeEach(function () {
    config([
        'queue.default' => 'database',
        'queue.failed.database' => config('database.default'),
        'queue.worker.mode' => 'supervisor',
        'cache.default' => 'database',
    ]);
});

it('defaults to supervisor and routes fixed worker arguments to the configured lanes', function () {
    $queue = require config_path('queue.php');
    expect($queue['worker']['mode'])->toBe('supervisor');

    config(['queue.connections.database.queue' => 'site-deliveries']);
    expect(WorkerDeployment::arguments('default', 'supervisor'))->toBe([
        'connection' => 'database', '--queue' => 'site-deliveries', '--sleep' => 1,
        '--tries' => 3, '--timeout' => 60, '--max-time' => 3600,
    ]);
    expect(WorkerDeployment::arguments('password-recovery', 'scheduler'))->toBe([
        'connection' => 'database', '--queue' => 'password-recovery', '--sleep' => 1, '--tries' => 1,
        '--timeout' => 30, '--max-time' => 12, '--max-jobs' => 16, '--stop-when-empty' => true,
    ]);
});

it('preserves the actual job timeouts and retry policies within the reservation window', function () {
    foreach ([
        [SendAccountMessage::class, null, 3], [SendContactNotification::class, 60, 1],
        [SendFormDelivery::class, 60, 1], [SendStaffInvitation::class, 30, 3],
        [ProcessPasswordRecovery::class, 30, 1],
    ] as [$class, $timeout, $tries]) {
        $defaults = (new ReflectionClass($class))->getDefaultProperties();
        expect($defaults['timeout'] ?? null)->toBe($timeout)
            ->and($defaults['tries'])->toBe($tries)
            ->and($timeout ?? WorkerDeployment::DEFAULT_TIMEOUT)->toBeLessThan(config('queue.connections.database.retry_after'));
    }
});

it('rejects unsupported deployment configuration with fixed diagnostics', function (string $key, mixed $value, string $message) {
    config([$key => $value]);
    $this->artisan('deploy:preflight')->expectsOutputToContain($message)->assertExitCode(1);
    $this->artisan('queues:work', ['lane' => 'default'])->expectsOutputToContain($message)->assertExitCode(2);
})->with([
    ['queue.worker.mode', 'unsupported', 'Set QUEUE_WORKER_MODE to supervisor or scheduler.'],
    ['queue.default', 'sync', 'Set QUEUE_CONNECTION=database'],
    ['queue.connections.database.queue', 'Password-Recovery', 'Use a simple DB_QUEUE name distinct'],
    ['queue.connections.database.queue', 'default,password-recovery', 'Use a simple DB_QUEUE name distinct'],
    ['queue.connections.database.connection', 'other-store', 'Leave DB_QUEUE_CONNECTION unset'],
    ['queue.connections.database.retry_after', 60, 'Set DB_QUEUE_RETRY_AFTER above 60 seconds'],
]);

it('rejects the other launcher profile and unknown lanes before starting the worker', function () {
    config(['queue.worker.mode' => 'scheduler']);
    $this->artisan('queues:work', ['lane' => 'default'])->assertExitCode(2);
    $this->artisan('queues:work', ['lane' => 'both', '--mode' => 'scheduler'])->assertExitCode(2);
    $this->assertDatabaseEmpty('jobs');
});

it('provides read-only preflight diagnostics without claiming host readiness', function () {
    $this->artisan('deploy:preflight')->expectsOutputToContain('PASS No release migrations are pending.')
        ->expectsOutputToContain('UNVERIFIED Worker liveness')->assertSuccessful();
    $this->assertDatabaseEmpty('jobs');
    $this->assertDatabaseEmpty('failed_jobs');
    $this->assertDatabaseEmpty('cache_locks');
});

it('rejects unsafe mail transport and reports missing queue storage without leaking configuration', function () {
    config(['mail.default' => 'smtp', 'mail.mailers.smtp.url' => 'smtp://fixture-user:private-fixture-secret@example.test:587?timeout=90',
        'queue.connections.database.table' => 'missing_queue_store']);
    $this->artisan('deploy:preflight')->expectsOutputToContain('FAIL Apply the reviewed jobs-table migration')
        ->expectsOutputToContain('FAIL Choose a non-logging supported mail transport')
        ->doesntExpectOutputToContain('private-fixture-secret')->assertExitCode(1);

    config(['mail.default' => 'log']);
    $this->artisan('deploy:preflight')->expectsOutputToContain('FAIL Review the security mail transport')->assertExitCode(1);
});

it('reports queue aggregates without disclosing recipients, commands or failure text', function () {
    $this->freezeSecond();
    $now = now()->timestamp;
    $row = ['payload' => 'private-payload@example.test', 'attempts' => 0, 'created_at' => $now - 68, 'available_at' => $now - 30, 'reserved_at' => null];
    config(['queue.connections.database.queue' => 'site-deliveries']);
    DB::table('jobs')->insert([
        ['queue' => 'site-deliveries'] + $row,
        ['queue' => 'password-recovery'] + $row,
        ['queue' => 'password-recovery', 'reserved_at' => $now - 95] + $row,
        ['queue' => 'password-recovery', 'available_at' => $now + 10] + $row,
    ]);
    DB::table('failed_jobs')->insert(['uuid' => (string) Str::uuid(), 'connection' => 'database', 'queue' => 'password-recovery',
        'payload' => 'private-payload@example.test', 'exception' => 'private-transport-detail']);
    $this->artisan('queues:health')
        ->expectsOutputToContain('PASS default pending=1 reserved=0 delayed=0')
        ->expectsOutput('WARN password-recovery pending=1 reserved=1 delayed=1 oldest_pending_seconds=68 failed=1 stale_reservations=1 expired_pending=0')
        ->expectsOutputToContain('UNVERIFIED Worker liveness')
        ->doesntExpectOutputToContain('private-payload')->doesntExpectOutputToContain('private-transport-detail')
        ->assertExitCode(2);
    $this->assertDatabaseCount('jobs', 4);
    $this->assertDatabaseCount('failed_jobs', 1);
});

it('flags expiry and an empty queue never implies worker liveness', function () {
    $this->freezeSecond();
    $this->artisan('queues:health')->expectsOutputToContain('UNVERIFIED Worker liveness')->assertSuccessful();
    DB::table('jobs')->insert(['queue' => 'password-recovery', 'payload' => '{}', 'attempts' => 0,
        'created_at' => now()->timestamp - 121, 'available_at' => now()->timestamp]);
    $this->artisan('queues:health')->expectsOutput('FAIL password-recovery pending=1 reserved=0 delayed=0 oldest_pending_seconds=121 failed=0 stale_reservations=0 expired_pending=1')
        ->assertExitCode(1);
    $this->assertDatabaseCount('jobs', 1);
});
