<?php

use App\Jobs\SendStaffInvitation;
use App\Models\Role;
use App\Models\StaffInvitation;
use App\Models\User;
use App\Security\Rbac;
use App\Services\EmailReservations;
use App\Services\RbacAdministration;
use App\Services\StaffInvitations;
use App\Services\StaffLifecycle;
use App\Services\UserAccounts;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\QueryException;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mime\RawMessage;
use Tests\Support\ConcurrencyFailure;
use Tests\Support\ConcurrencyRunner;
use Tests\Support\ConcurrencyScenarios;
use Tests\Support\MariaDbLockObserver;

require_once dirname(__DIR__).'/Support/ConcurrencyRunner.php';
require_once dirname(__DIR__).'/Support/ConcurrencyScenarios.php';
require_once dirname(__DIR__).'/Support/MariaDbLockObserver.php';
$runner = new ConcurrencyRunner('staff', ConcurrencyScenarios::for('staff'), ($argv[1] ?? '') === '--worker');
$runner->run(function () use ($runner, $argv) {
    if (getenv('RBAC_CONCURRENCY_TEST') !== '1' || getenv('APP_ENV') !== 'testing' || getenv('DB_CONNECTION') !== 'mysql' || getenv('DB_HOST') !== '127.0.0.1' || ! str_starts_with((string) getenv('DB_DATABASE'), 'gc_rbac_')) {
        throw new ConcurrencyFailure('Explicit isolated local gc_rbac_* test database required.');
    }
    require dirname(__DIR__, 2).'/vendor/autoload.php';
    $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    $realQueue = Queue::getFacadeRoot();
    $realNotifications = Notification::getFacadeRoot();
    Queue::fake();
    Notification::fake();
    function staffSignal(string $message): void
    {
        echo $message."\n";
        flush();
    }
    function staffVerify(bool $result, string $message): void
    {
        if (! $result) {
            throw new ConcurrencyFailure($message);
        }
    }
    function staffProceed(): void
    {
        staffVerify(ConcurrencyRunner::current()->readLine(STDIN) === 'continue', 'Missing release barrier');
    }
    function staffFixtureInvite(User $root, string $email): StaffInvitation
    {
        return app(StaffInvitations::class)->create($root->fresh(), $root->fresh()->auth_version, ['name' => 'Concurrency fixture', 'email' => $email, 'role_ids' => [Role::findByName('Viewer')->id]]);
    }
    function staffFixtureToken(StaffInvitation $invite): string
    {
        $job = Queue::pushed(SendStaffInvitation::class, fn ($j) => $j->invitationId === $invite->id)->last();

        return (fn () => $this->token)->call($job);
    }

    if (($argv[1] ?? '') === '--worker') {
        [$mode,$actorId,$targetId] = array_slice($argv, 2);
        // Secrets travel through a pipe, never command arguments, stdout or logs.
        $wire = json_decode(ConcurrencyRunner::current()->readLine(STDIN), true, 512, JSON_THROW_ON_ERROR);
        if ($mode === 'deliver-invitation') {
            Queue::swap($realQueue);
            Notification::swap($realNotifications);
            config(['queue.default' => 'database']);
            $transport = new class extends ArrayTransport
            {
                public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
                {
                    staffSignal(DB::transactionLevel() === 0 ? 'mail' : 'mail:transaction');
                    staffProceed();

                    return parent::send($message, $envelope);
                }
            };
            Mail::mailer()->setSymfonyTransport($transport);
            staffVerify(Artisan::call('queue:work', ['connection' => 'database', '--queue' => 'default', '--once' => true]) === 0
                && $transport->messages()->count() === 1, 'Database worker did not deliver exactly one test message');
            staffSignal('ok');

            return;
        }
        try {
            $actor = (int) $actorId ? User::findOrFail((int) $actorId) : null;
            $operation = function () use ($mode, $actor, $targetId, $wire) {
                if (str_starts_with($mode, 'accept')) {
                    $invite = StaffInvitation::findOrFail((int) $targetId);
                    app(StaffInvitations::class)->accept($invite, $wire['token'], $invite->email, 'synthetic-concurrency-password');
                } elseif ($mode === 'revoke-held') {
                    app(StaffInvitations::class)->revoke($actor, $actor->auth_version, StaffInvitation::findOrFail((int) $targetId));
                } elseif ($mode === 'resend-held') {
                    app(StaffInvitations::class)->resend($actor, $actor->auth_version, StaffInvitation::findOrFail((int) $targetId));
                } elseif ($mode === 'issuer-revoke-held' || $mode === 'issuer-revoke') {
                    Rbac::revoke($actor);
                } elseif ($mode === 'issuer-suspend-held' || $mode === 'suspend-held' || $mode === 'suspend') {
                    app(StaffLifecycle::class)->status($actor, $actor->auth_version, User::findOrFail((int) $targetId), 'suspended');
                } elseif ($mode === 'roles-held') {
                    $role = Role::findByName('Viewer');
                    app(RbacAdministration::class)->role($actor, $role, ['name' => 'Viewer', 'permissions' => [...$role->permissions->pluck('name')->all(), 'pages.publish']]);
                } elseif ($mode === 'expire-held') {
                    StaffInvitation::findOrFail((int) $targetId)->forceFill(['expires_at' => now()->subMinute()])->save();
                } elseif ($mode === 'profile') {
                    app(UserAccounts::class)->profile($actor, $actor->auth_version, ['name' => 'Forbidden concurrent profile'], null);
                } elseif (str_starts_with($mode, 'create-user')) {
                    app(UserAccounts::class)->create($actor, $actor->auth_version, ['name' => 'Must not overwrite', 'email' => $wire['email'], 'password' => 'synthetic-concurrency-password']);
                } elseif (str_starts_with($mode, 'issue-reviewed')) {
                    $invite = app(StaffInvitations::class)->create($actor, $wire['actor_version'], ['name' => 'Issuer lease fixture', 'email' => $wire['email'], 'role_ids' => [Role::findByName('Viewer')->id]]);
                    staffVerify(hash_equals($invite->issuer_version, hash('sha256', $actor->fresh()->auth_version)), 'Issuer snapshot was stale at creation');
                } elseif ($mode === 'resend-reviewed') {
                    $invite = StaffInvitation::findOrFail((int) $targetId);
                    app(StaffInvitations::class)->resend($actor, $wire['actor_version'], $invite);
                    staffVerify(hash_equals($invite->fresh()->issuer_version, hash('sha256', $actor->fresh()->auth_version)), 'Issuer snapshot was stale at resend');
                } elseif ($mode === 'hold-held') {
                    // Barrier-only transaction: the waiting request must perform its own reclamation.
                } elseif (str_starts_with($mode, 'create-invite')) {
                    staffFixtureInvite($actor, $wire['email']);
                } elseif (str_starts_with($mode, 'renew')) {
                    app(UserAccounts::class)->profile($actor, $wire['actor_version'] ?? $actor->auth_version, ['email' => $wire['email']], null);
                } elseif (str_starts_with($mode, 'verify')) {
                    app(StaffLifecycle::class)->verifyEmail($actor, $wire['actor_version'] ?? $actor->auth_version, $wire['hash'], $wire['version_hash']);
                } elseif (str_starts_with($mode, 'cleanup')) {
                    app(EmailReservations::class)->expire($wire['email']);
                } else {
                    throw new ConcurrencyFailure('Unknown worker mode');
                }
            };
            if (str_ends_with($mode, '-held')) {
                Rbac::mutate(function () use ($operation) {
                    $operation();
                    staffSignal('lock-held');
                    staffProceed();
                });
            } else {
                $announced = false;
                DB::connection()->beforeExecuting(function ($sql) use (&$announced, $wire) {
                    if (! $announced && str_contains($sql, 'rbac_state') && str_contains(strtolower($sql), 'for update')) {
                        $announced = true;
                        staffSignal('attempting-lock');
                        if ($wire['observe_lock'] ?? false) {
                            staffSignal('waiting-connection:'.DB::selectOne('select connection_id() as id')->id);
                        }
                    }
                });
                $operation();
            }
            staffSignal('ok');
        } catch (ValidationException|AuthenticationException|AuthorizationException $e) {
            staffSignal('blocked:'.class_basename($e));
        } catch (HttpException $e) {
            staffVerify($e->getStatusCode() === 403, 'Unexpected HTTP denial');
            staffSignal('blocked:HttpException');
        }

        return;
    }
    function staffWorker(string $mode, int $actor, int $target, array $wire = []): array
    {
        $process = proc_open([PHP_BINARY, __FILE__, '--worker', $mode, (string) $actor, (string) $target], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, base_path());
        staffVerify(is_resource($process), 'Worker unavailable');
        $tracked = ConcurrencyRunner::current()->track($process, $pipes);
        stream_set_timeout($pipes[1], 30);
        fwrite($pipes[0], json_encode($wire, JSON_THROW_ON_ERROR)."\n");
        fflush($pipes[0]);

        return $tracked;
    }
    function staffExpect(array $worker, string $expected): void
    {
        $actual = ConcurrencyRunner::current()->readLine($worker[1][1]);
        staffVerify($actual === $expected, "Expected '$expected', received '$actual'");
    }
    function staffRelease(array $worker): void
    {
        fwrite($worker[1][0], "continue\n");
        fflush($worker[1][0]);
    }
    function staffFinish(array $worker): void
    {
        ConcurrencyRunner::current()->finish($worker);
    }
    function staffPair(array $first, array $second, string $result): void
    {
        staffExpect($second, 'attempting-lock');
        staffRelease($first);
        staffExpect($first, 'ok');
        staffExpect($second, $result);
        staffFinish($first);
        staffFinish($second);
    }
    function staffRootFixture(): User
    {
        $user = User::factory()->create();
        Artisan::call('rbac:super-admin', ['user' => $user->id, '--reviewed' => true]);

        return $user->fresh();
    }

    staffVerify(DB::getDriverName() === 'mysql' && User::count() === 0, 'Use a fresh migrated test database; existing accounts are never cleared');
    $root = staffRootFixture();
    $recovery = staffRootFixture();
    foreach (['accept', 'revoke', 'resend', 'issuer-revoke', 'issuer-suspend', 'roles', 'expire', 'create-user'] as $case) {
        $runner->begin('invitation.'.$case);
        $email = Str::uuid().'@staff-concurrency.test';
        $invite = staffFixtureInvite($root, $email);
        $wire = ['token' => staffFixtureToken($invite), 'email' => $email];
        $firstMode = match ($case) {
            'accept','create-user' => 'accept-held',default => $case.'-held'
        };
        $first = staffWorker($firstMode, $case === 'accept' || $case === 'create-user' ? 0 : ($case === 'issuer-suspend' ? $recovery->id : $root->id), $case === 'issuer-revoke' || $case === 'issuer-suspend' ? $root->id : $invite->id, $wire);
        staffExpect($first, 'lock-held');
        $second = staffWorker($case === 'create-user' ? 'create-user' : 'accept', $case === 'create-user' ? $root->id : 0, $invite->id, $wire);
        staffPair($first, $second, 'blocked:ValidationException');
        $accepted = in_array($case, ['accept', 'create-user']);
        staffVerify(User::where('email', $email)->count() === ($accepted ? 1 : 0), 'Invitation race created duplicate or unauthorized account');
        staffVerify((bool) $invite->fresh()->accepted_at === $accepted, 'Invitation state mismatch');
        if ($case === 'roles') {
            $role = Role::findByName('Viewer');
            app(RbacAdministration::class)->role($root->fresh(), $role, ['name' => 'Viewer', 'permissions' => array_values(array_diff($role->permissions->pluck('name')->all(), ['pages.publish']))]);
        }
        if ($case === 'issuer-suspend') {
            app(StaffLifecycle::class)->status($recovery->fresh(), $recovery->fresh()->auth_version, $root->fresh(), 'active');
        }
        $runner->pass('invitation.'.$case, 'Invitation race serializes across independent connections');
    }
    $runner->begin('invitation.duplicate-create');
    $email = Str::uuid().'@staff-concurrency.test';
    $first = staffWorker('create-invite-held', $root->id, 0, ['email' => $email]);
    staffExpect($first, 'lock-held');
    $second = staffWorker('create-invite', $root->id, 0, ['email' => $email]);
    staffPair($first, $second, 'blocked:ValidationException');
    staffVerify(StaffInvitation::where('email', $email)->count() === 1, 'Duplicate pending invitations');
    $runner->pass('invitation.duplicate-create', 'One pending invitation reserves the identity');
    $runner->begin('invitation.delayed-delivery');
    $fakeQueue = Queue::getFacadeRoot();
    $previousConnection = config('queue.default');
    Queue::swap($realQueue);
    config(['queue.default' => 'database']);
    try {
        $invite = staffFixtureInvite($root, Str::uuid().'@staff-concurrency.test');
    } finally {
        Queue::swap($fakeQueue);
        config(['queue.default' => $previousConnection]);
    }
    staffVerify(DB::table('jobs')->where('queue', 'default')->count() === 1, 'Invitation did not reach the default database queue');
    $original = $invite->token_hash;
    $delivery = staffWorker('deliver-invitation', 0, 0);
    staffExpect($delivery, 'mail');
    $unrelated = User::factory()->create();
    staffVerify($unrelated->fresh() !== null, 'An unrelated RBAC write did not commit during transport');
    app(StaffInvitations::class)->resend($root->fresh(), $root->fresh()->auth_version, $invite);
    staffRelease($delivery);
    staffExpect($delivery, 'ok');
    staffFinish($delivery);
    $current = $invite->fresh();
    staffVerify($current->token_hash !== $original && $current->last_sent_at === null && $current->delivery_failed_at === null
        && $current->accepted_at === null && $current->resend_count === 1, 'Old delivery changed the current invitation');
    staffVerify(! DB::table('security_audit_logs')->where('subject', 'invitation:'.$invite->id)->where('action', 'invitation.sent')->exists()
        && DB::table('jobs')->where('queue', 'default')->doesntExist(), 'Old delivery produced an inaccurate audit or did not drain');
    $runner->pass('invitation.delayed-delivery', 'Real default queue transport held no database lock; unrelated write and resend committed without stale delivery state');
    $runner->begin('profile.suspension');
    $target = User::factory()->create();
    app(RbacAdministration::class)->assign($root->fresh(), $target, ['roles' => [Role::findByName('Viewer')->id], 'cms_access' => true, 'is_active' => true]);
    $originalName = $target->name;
    $first = staffWorker('suspend-held', $root->id, $target->id);
    staffExpect($first, 'lock-held');
    $second = staffWorker('profile', $target->id, 0);
    staffPair($first, $second, 'blocked:AuthenticationException');
    staffVerify(! $target->fresh()->is_active && $target->fresh()->name === $originalName, 'Suspension race persisted stale profile');
    $runner->pass('profile.suspension', 'Suspension rejects the stale profile');
    $runner->begin('root.competing-suspension');
    $first = staffWorker('suspend-held', $root->id, $recovery->id);
    staffExpect($first, 'lock-held');
    $second = staffWorker('suspend', $recovery->id, $root->id);
    staffPair($first, $second, 'blocked:AuthenticationException');
    staffVerify(Rbac::activeSupers() === 1, 'Competing suspension lost last Super Admin');
    $runner->pass('root.competing-suspension', 'One active Super Admin remains');
    $runner->begin('audit.acceptance');
    $invite = staffFixtureInvite($root, Str::uuid().'@staff-concurrency.test');
    $before = User::count();
    DB::unprepared("CREATE TRIGGER staff_test_audit_failure BEFORE INSERT ON security_audit_logs FOR EACH ROW BEGIN IF NEW.action IN ('invitation.accepted', 'user.suspended') THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'synthetic audit failure'; END IF; END");
    try {
        try {
            app(StaffInvitations::class)->accept($invite, staffFixtureToken($invite), $invite->email, 'synthetic-concurrency-password');
            throw new ConcurrencyFailure('Audit fault was ignored');
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) !== '45000') {
                throw $e;
            }
            staffVerify(User::count() === $before && ! $invite->fresh()->accepted_at, 'Acceptance audit rollback lost integrity');
        }
        $runner->pass('audit.acceptance', 'Audit rejection rolls back account, membership and acceptance');
        $runner->begin('audit.suspension');
        $target = User::factory()->create();
        $nonce = $target->auth_version;
        try {
            app(StaffLifecycle::class)->status($root->fresh(), $root->fresh()->auth_version, $target, 'suspended');
            throw new ConcurrencyFailure('Status audit fault was ignored');
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) !== '45000') {
                throw $e;
            }
            staffVerify($target->fresh()->is_active && $target->fresh()->auth_version === $nonce, 'Status audit rollback lost integrity');
        }
    } finally {
        ConcurrencyRunner::current()->cleanup(fn () => DB::unprepared('DROP TRIGGER staff_test_audit_failure'));
    }

    $runner->pass('audit.suspension', 'Audit rejection rolls back lifecycle state and epoch');
    // New reservation races additionally observe the second connection waiting in
    // InnoDB before releasing the first transaction, rather than only a pre-SQL signal.
    function staffObservedPair(array $first, array $second, string $expected): void
    {
        staffExpect($second, 'attempting-lock');
        $connection = ConcurrencyRunner::current()->readLine($second[1][1]);
        staffVerify((bool) preg_match('/^waiting-connection:([0-9]+)$/', $connection, $match), 'Missing observer connection');
        MariaDbLockObserver::waitFor((int) $match[1]);
        staffRelease($first);
        staffExpect($first, 'ok');
        staffExpect($second, $expected);
        staffFinish($first);
        staffFinish($second);
    }
    foreach (['verify-create', 'reclaim-verify', 'renew-cleanup', 'verify-cleanup', 'cleanup-renew', 'accept-verify', 'cleanup-invite'] as $case) {
        $runner->begin('reservation.'.$case);
        $holder = User::factory()->create();
        $original = $holder->email;
        $email = Str::uuid().'@reservation-concurrency.test';
        $invite = $case === 'accept-verify' ? staffFixtureInvite($root->fresh(), $email) : null;
        if ($invite) {
            // Legacy inconsistent reservation: acceptance must safely reclaim only an expired lease.
            Rbac::mutate(fn () => $holder->forceFill(['pending_email' => $email, 'pending_email_expires_at' => now()->subMinute()])->save());
        } else {
            app(UserAccounts::class)->profile($holder, $holder->auth_version, ['email' => $email], null);
            if (in_array($case, ['reclaim-verify', 'renew-cleanup', 'cleanup-renew', 'cleanup-invite'])) {
                $holder->refresh();
                Rbac::mutate(fn () => $holder->forceFill(['pending_email_expires_at' => now()->subMinute()])->save());
            }
        }
        $holder->refresh();
        $wire = ['email' => $email, 'actor_version' => $holder->auth_version, 'hash' => hash('sha256', $email), 'version_hash' => hash('sha256', $holder->auth_version)];
        [$firstMode, $firstActor, $firstTarget, $secondMode, $secondActor, $expected] = match ($case) {
            'verify-create' => ['verify-held', $holder->id, 0, 'create-user', $root->id, 'blocked:ValidationException'],
            'reclaim-verify' => ['create-user-held', $root->id, 0, 'verify', $holder->id, 'blocked:AuthenticationException'],
            'renew-cleanup' => ['renew-held', $holder->id, 0, 'cleanup', 0, 'ok'],
            'verify-cleanup' => ['verify-held', $holder->id, 0, 'cleanup', 0, 'ok'],
            'cleanup-renew' => ['cleanup-held', 0, 0, 'renew', $holder->id, 'blocked:AuthenticationException'],
            'accept-verify' => ['accept-held', 0, $invite->id, 'verify', $holder->id, 'blocked:AuthenticationException'],
            'cleanup-invite' => ['cleanup-held', 0, 0, 'create-invite', $root->id, 'ok'],
        };
        $firstWire = $case === 'accept-verify' ? [...$wire, 'token' => staffFixtureToken($invite)] : $wire;
        $first = staffWorker($firstMode, $firstActor, $firstTarget, $firstWire);
        staffExpect($first, 'lock-held');
        $second = staffWorker($secondMode, $secondActor, 0, [...$wire, 'observe_lock' => true]);
        staffObservedPair($first, $second, $expected);
        $holder->refresh();
        staffVerify($holder->email === (in_array($case, ['verify-create', 'verify-cleanup']) ? $email : $original), 'Race changed the wrong current identity');
        staffVerify($holder->pending_email === ($case === 'renew-cleanup' ? $email : null), 'Race released a renewed lease or reinstated stale pending data');
        if ($case === 'renew-cleanup') {
            staffVerify(EmailReservations::active($holder), 'Renewed lease expired early');
        }
        if ($case === 'cleanup-invite') {
            staffVerify(StaffInvitation::where('email', $email)->count() === 1, 'Invitation did not reclaim expired reservation');
        } else {
            staffVerify(User::where('email', $email)->count() === (in_array($case, ['verify-create', 'verify-cleanup', 'reclaim-verify', 'accept-verify']) ? 1 : 0), 'Duplicate or missing current identity');
        }
        $runner->pass('reservation.'.$case, 'Ownership preserved with an observed InnoDB row lock wait');
    }
    $runner->begin('audit.reservation-expiry');
    $holder = User::factory()->create();
    Rbac::mutate(fn () => $holder->forceFill(['pending_email' => Str::uuid().'@reservation-concurrency.test', 'pending_email_expires_at' => now()->subMinute()])->save());
    $nonce = $holder->auth_version;
    DB::unprepared("CREATE TRIGGER staff_expiry_failure BEFORE INSERT ON security_audit_logs FOR EACH ROW BEGIN IF NEW.action = 'user.email_reservation_expired' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'synthetic audit failure'; END IF; END");
    try {
        try {
            app(EmailReservations::class)->expire();
            throw new ConcurrencyFailure('Expiry audit fault ignored');
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) !== '45000') {
                throw $e;
            }
            staffVerify($holder->fresh()->pending_email !== null && $holder->fresh()->auth_version === $nonce, 'Expiry audit fault lost reservation integrity');
        }
    } finally {
        ConcurrencyRunner::current()->cleanup(fn () => DB::unprepared('DROP TRIGGER staff_expiry_failure'));
    }
    $runner->pass('audit.reservation-expiry', 'Audit rejection rolls back lease cleanup and epoch');
    // Issuer-self reclamation must distinguish its own local epoch rotation from
    // another transaction's cleanup/revocation. All cases observe a real lock wait.
    foreach (['create', 'resend', 'revoke-before', 'cleanup-before', 'revoke-after'] as $case) {
        $runner->begin('issuer.'.$case);
        $root->refresh();
        $email = Str::uuid().'@issuer-concurrency.test';
        $invite = $case === 'resend' ? staffFixtureInvite($root, $email) : null;
        if ($invite) {
            Rbac::mutate(fn () => $root->forceFill(['pending_email' => $email, 'pending_email_expires_at' => now()->subMinute()])->save());
        } else {
            app(UserAccounts::class)->profile($root, $root->auth_version, ['email' => $email], null);
            $root->refresh();
            Rbac::mutate(fn () => $root->forceFill(['pending_email_expires_at' => now()->subMinute()])->save());
        }
        $root->refresh();
        $wire = ['email' => $email, 'actor_version' => $root->auth_version];
        $before = $root->auth_version;
        $firstMode = match ($case) {
            'revoke-before' => 'issuer-revoke-held', 'cleanup-before' => 'cleanup-held', 'revoke-after' => 'issue-reviewed-held', default => 'hold-held'
        };
        $first = staffWorker($firstMode, $root->id, 0, $wire);
        staffExpect($first, 'lock-held');
        $secondMode = match ($case) {
            'resend' => 'resend-reviewed', 'revoke-after' => 'issuer-revoke', default => 'issue-reviewed'
        };
        $second = staffWorker($secondMode, $root->id, $invite?->id ?? 0, [...$wire, 'observe_lock' => true]);
        staffObservedPair($first, $second, in_array($case, ['revoke-before', 'cleanup-before']) ? 'blocked:AuthenticationException' : 'ok');
        $saved = StaffInvitation::where('email', $email)->first();
        $root->refresh();
        staffVerify($root->auth_version !== $before, 'Issuer session epoch was not revoked');
        if (in_array($case, ['revoke-before', 'cleanup-before'])) {
            staffVerify($saved === null, 'Stale request adopted an externally changed epoch');
        } else {
            staffVerify($saved !== null && $saved->accepted_at === null, 'Issuer race lost invitation state');
            staffVerify(hash_equals($saved->issuer_version, hash('sha256', $root->auth_version)) === ($case !== 'revoke-after'), 'Issuer snapshot did not distinguish later revocation');
            $expected = Role::findByName('Viewer')->permissions->pluck('name')->sort()->values()->all();
            staffVerify($saved->role_snapshot[0]['permissions'] === $expected, 'Reclamation changed delegation snapshot');
        }
        $runner->pass('issuer.'.$case, 'Request-bound epoch and delegation preserved with an observed InnoDB row lock wait');
    }
    $runner->begin('audit.issuer-invitation');
    $root->refresh();
    $email = Str::uuid().'@issuer-concurrency.test';
    Rbac::mutate(fn () => $root->forceFill(['pending_email' => $email, 'pending_email_expires_at' => now()->subMinute()])->save());
    $before = $root->auth_version;
    DB::unprepared("CREATE TRIGGER issuer_creation_failure BEFORE INSERT ON security_audit_logs FOR EACH ROW BEGIN IF NEW.action = 'invitation.created' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'synthetic audit failure'; END IF; END");
    try {
        try {
            staffFixtureInvite($root, $email);
            throw new ConcurrencyFailure('Issuer invitation audit fault ignored');
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) !== '45000') {
                throw $e;
            }
            staffVerify($root->fresh()->auth_version === $before && $root->fresh()->pending_email === $email && ! StaffInvitation::where('email', $email)->exists(), 'Issuer cleanup did not roll back with failed invitation');
        }
    } finally {
        ConcurrencyRunner::current()->cleanup(fn () => DB::unprepared('DROP TRIGGER issuer_creation_failure'));
    }
    $runner->pass('audit.issuer-invitation', 'Audit rejection rolls back issuer-local cleanup and epoch');
    staffSignal('Database: '.DB::selectOne('select version() as version')->version.'; isolation: '.DB::selectOne('select @@tx_isolation as isolation_level')->isolation_level);

});
