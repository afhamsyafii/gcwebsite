<?php

use App\Jobs\ProcessPasswordRecovery;
use App\Models\Role;
use App\Models\User;
use App\Services\Auth\PasswordRecovery;
use App\Services\Forms\Recaptcha;
use App\Services\StaffInvitations;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Events\JobTimedOut;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Symfony\Component\Console\Input\ArgvInput;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mime\RawMessage;
use Tests\Support\QueueDeploymentProbe;

$root = getenv('QUEUE_DEPLOY_FIXTURE');
if (getenv('APP_ENV') !== 'testing' || ! is_string($root) || ! str_starts_with($root, '/tmp/gc-queue-profile-')
    || realpath($root) !== $root || getenv('DB_CONNECTION') !== 'sqlite' || getenv('DB_DATABASE') !== "$root/site.sqlite"
    || getenv('MAIL_MAILER') !== 'array' || getenv('APP_CONFIG_CACHE') !== "$root/config.php") {
    fwrite(STDERR, "Disposable queue deployment fixture required.\n");
    exit(1);
}

define('ARTISAN_BINARY', __FILE__);
define('LARAVEL_START', microtime(true));
require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

// PHP 8.4 supports BEGIN IMMEDIATE in Laravel's SQLite driver. Reserve SQLite's
// write slot before reading a job so concurrent pops cannot deadlock while
// upgrading read locks. Hold it only for the real short database transaction.
config([
    'database.connections.sqlite.transaction_mode' => 'IMMEDIATE',
    'database.connections.sqlite.busy_timeout' => 2000,
]);

$trace = static function (object $event, string $phase) use ($root): void {
    $job = $event->job;
    $kind = $job->resolveName();
    if ($phase !== 'start' && $event instanceof JobProcessed && $job->hasFailed()) {
        return;
    }
    $id = (int) $job->getJobId();
    $created = $phase === 'start' ? DB::table('jobs')->where('id', $id)->value('created_at') : null;
    file_put_contents("$root/events.jsonl", json_encode([
        'phase' => $phase, 'queue' => $job->getQueue(), 'kind' => class_basename($kind),
        'job' => $id, 'at' => microtime(true), 'created' => $created,
    ], JSON_THROW_ON_ERROR)."\n", FILE_APPEND | LOCK_EX);
};
foreach ([JobProcessing::class => 'start', JobProcessed::class => 'complete', JobFailed::class => 'failed', JobTimedOut::class => 'timeout'] as $event => $phase) {
    Event::listen($event, fn (object $message) => $trace($message, $phase));
}

Mail::mailer()->setSymfonyTransport(new class($root) extends ArrayTransport
{
    public function __construct(private readonly string $root)
    {
        parent::__construct();
    }

    public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
    {
        if (DB::transactionLevel() !== 0) {
            throw new TransportException('Fixture transport entered a database transaction.');
        }
        $mode = trim(file_get_contents($this->root.'/mail-mode'));
        if ($mode === 'delay') {
            sleep(1); // Controlled transport latency, independent of scheduler synchronization.
        }
        if ($mode === 'fail') {
            throw new TransportException('Synthetic private transport detail.');
        }

        return parent::send($message, $envelope);
    }
});
Artisan::command('fixture:admit {cohort}', function () {
    $cohort = $this->argument('cohort');
    $counts = ['before' => 1, 'after' => 6, 'expired' => 1, 'failed' => 1];
    if (! isset($counts[$cohort])) {
        return 1;
    }
    $ids = [];
    for ($i = 0; $i < $counts[$cohort]; $i++) {
        $user = User::factory()->create();
        $admit = fn () => app(PasswordRecovery::class)->admit($user->email, app(Recaptcha::class), null);
        $accepted = $cohort === 'expired' ? Carbon::withTestNow(now()->subSeconds(121), $admit) : $admit();
        if (! $accepted) {
            return 1;
        }
        $ids[] = DB::table('jobs')->where('queue', ProcessPasswordRecovery::QUEUE)->max('id');
    }
    $this->line(json_encode($ids, JSON_THROW_ON_ERROR));

    return 0;
});

Artisan::command('fixture:enqueue {kind}', function () {
    $kind = $this->argument('kind');
    if ($kind === 'invite') {
        $root = User::factory()->create();
        if (Artisan::call('rbac:super-admin', ['user' => $root->id, '--reviewed' => true]) !== 0) {
            return 1;
        }
        $root->refresh();
        app(StaffInvitations::class)->create($root, $root->auth_version, [
            'email' => 'queue-invitation@example.test', 'name' => 'Queue fixture', 'role_ids' => [Role::findByName('Viewer')->id],
        ]);
    } else {
        $job = match ($kind) {
            'hold', 'crash' => new QueueDeploymentProbe(25),
            'timeout' => new QueueDeploymentProbe(20, 2),
            'quick' => new QueueDeploymentProbe(0),
            default => throw new LogicException('Unknown synthetic job kind.'),
        };
        Queue::connection('database')->push($job);
    }
    $this->line((string) DB::table('jobs')->where('queue', config('queue.connections.database.queue'))->max('id'));

    return 0;
});

exit($app->handleCommand(new ArgvInput));
