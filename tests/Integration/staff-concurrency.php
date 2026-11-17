<?php

use App\Jobs\SendStaffInvitation;
use App\Models\Role;
use App\Models\StaffInvitation;
use App\Models\User;
use App\Security\Rbac;
use App\Services\RbacAdministration;
use App\Services\StaffInvitations;
use App\Services\StaffLifecycle;
use App\Services\UserAccounts;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

if (getenv('RBAC_CONCURRENCY_TEST') !== '1' || getenv('APP_ENV') !== 'testing' || getenv('DB_CONNECTION') !== 'mysql' || getenv('DB_HOST') !== '127.0.0.1' || ! str_starts_with((string) getenv('DB_DATABASE'), 'gc_rbac_')) {
    throw new RuntimeException('Explicit isolated local gc_rbac_* test database required.');
}
require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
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
        throw new RuntimeException($message);
    }
}
function staffProceed(): void
{
    staffVerify(trim((string) fgets(STDIN)) === 'continue', 'Missing release barrier');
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
    $wire = json_decode((string) fgets(STDIN), true, 512, JSON_THROW_ON_ERROR);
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
            } elseif ($mode === 'issuer-revoke-held') {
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
            } elseif ($mode === 'create-user') {
                app(UserAccounts::class)->create($actor, $actor->auth_version, ['name' => 'Must not overwrite', 'email' => $wire['email'], 'password' => 'synthetic-concurrency-password']);
            } elseif (str_starts_with($mode, 'create-invite')) {
                staffFixtureInvite($actor, $wire['email']);
            } else {
                throw new RuntimeException('Unknown worker mode');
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
            DB::connection()->beforeExecuting(function ($sql) use (&$announced) {
                if (! $announced && str_contains($sql, 'rbac_state') && str_contains(strtolower($sql), 'for update')) {
                    $announced = true;
                    staffSignal('attempting-lock');
                }
            });
            $operation();
        }
        staffSignal('ok');
    } catch (ValidationException|AuthenticationException|AuthorizationException $e) {
        staffSignal('blocked:'.class_basename($e));
    } catch (Throwable $e) {
        fwrite(STDERR, 'Worker failed: '.class_basename($e)."\n");
        exit(1);
    }
    exit(0);
}
function staffWorker(string $mode, int $actor, int $target, array $wire = []): array
{
    $process = proc_open([PHP_BINARY, __FILE__, '--worker', $mode, (string) $actor, (string) $target], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, base_path());
    staffVerify(is_resource($process), 'Worker unavailable');
    stream_set_timeout($pipes[1], 30);
    fwrite($pipes[0], json_encode($wire, JSON_THROW_ON_ERROR)."\n");
    fflush($pipes[0]);

    return [$process, $pipes];
}
function staffExpect(array $worker, string $expected): void
{
    $actual = trim((string) fgets($worker[1][1]));
    staffVerify($actual === $expected, "Expected '$expected', received '$actual'");
}
function staffRelease(array $worker): void
{
    fwrite($worker[1][0], "continue\n");
    fflush($worker[1][0]);
}
function staffFinish(array $worker): void
{
    fclose($worker[1][0]);
    fclose($worker[1][1]);
    $error = stream_get_contents($worker[1][2]);
    fclose($worker[1][2]);
    staffVerify(proc_close($worker[0]) === 0, 'Worker failed: '.$error);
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
    staffSignal('PASS: invitation '.$case.' serializes across separate connections');
}
$email = Str::uuid().'@staff-concurrency.test';
$first = staffWorker('create-invite-held', $root->id, 0, ['email' => $email]);
staffExpect($first, 'lock-held');
$second = staffWorker('create-invite', $root->id, 0, ['email' => $email]);
staffPair($first, $second, 'blocked:ValidationException');
staffVerify(StaffInvitation::where('email', $email)->count() === 1, 'Duplicate pending invitations');
staffSignal('PASS: concurrent invitation creation reserves a single email identity');
$target = User::factory()->create();
app(RbacAdministration::class)->assign($root->fresh(), $target, ['roles' => [Role::findByName('Viewer')->id], 'cms_access' => true, 'is_active' => true]);
$originalName = $target->name;
$first = staffWorker('suspend-held', $root->id, $target->id);
staffExpect($first, 'lock-held');
$second = staffWorker('profile', $target->id, 0);
staffPair($first, $second, 'blocked:AuthenticationException');
staffVerify(! $target->fresh()->is_active && $target->fresh()->name === $originalName, 'Suspension race persisted stale profile');
staffSignal('PASS: suspension rejects a pending self-profile mutation');
$first = staffWorker('suspend-held', $root->id, $recovery->id);
staffExpect($first, 'lock-held');
$second = staffWorker('suspend', $recovery->id, $root->id);
staffPair($first, $second, 'blocked:AuthenticationException');
staffVerify(Rbac::activeSupers() === 1, 'Competing suspension lost last Super Admin');
staffSignal('PASS: competing Super Admin suspensions retain one active root');
$invite = staffFixtureInvite($root, Str::uuid().'@staff-concurrency.test');
$before = User::count();
DB::unprepared("CREATE TRIGGER staff_test_audit_failure BEFORE INSERT ON security_audit_logs FOR EACH ROW BEGIN IF NEW.action IN ('invitation.accepted', 'user.suspended') THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'synthetic audit failure'; END IF; END");
try {
    try {
        app(StaffInvitations::class)->accept($invite, staffFixtureToken($invite), $invite->email, 'synthetic-concurrency-password');
        throw new RuntimeException('Audit fault was ignored');
    } catch (QueryException $e) {
        staffVerify(User::count() === $before && ! $invite->fresh()->accepted_at, 'Acceptance audit rollback lost integrity');
    }
    $target = User::factory()->create();
    $nonce = $target->auth_version;
    try {
        app(StaffLifecycle::class)->status($root->fresh(), $root->fresh()->auth_version, $target, 'suspended');
        throw new RuntimeException('Status audit fault was ignored');
    } catch (QueryException $e) {
        staffVerify($target->fresh()->is_active && $target->fresh()->auth_version === $nonce, 'Status audit rollback lost integrity');
    }
} finally {
    DB::unprepared('DROP TRIGGER staff_test_audit_failure');
}
staffSignal('PASS: actual-engine audit failure rolls back acceptance account membership and invitation state');
staffSignal('PASS: actual-engine audit failure rolls back suspension metadata access state and nonce');
staffSignal('Database: '.DB::selectOne('select version() as version')->version.'; isolation: '.DB::selectOne('select @@tx_isolation as isolation_level')->isolation_level);
