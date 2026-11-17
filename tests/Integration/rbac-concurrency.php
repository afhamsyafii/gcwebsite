<?php

use App\Models\CompanyDetails;
use App\Models\Role;
use App\Models\User;
use App\Security\Rbac;
use App\Services\RbacAdministration;
use App\Services\UserAccounts;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Events\Validated;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

// Destructive fixtures are permitted only in an explicitly selected local test database.
if (getenv('RBAC_CONCURRENCY_TEST') !== '1' || getenv('APP_ENV') !== 'testing' || getenv('DB_CONNECTION') !== 'mysql' || getenv('DB_HOST') !== '127.0.0.1' || ! str_starts_with((string) getenv('DB_DATABASE'), 'gc_rbac_')) {
    throw new RuntimeException('Select an isolated local gc_rbac_* test database explicitly.');
}
require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

function signal(string $message): void
{
    echo $message."\n";
    flush();
}
function proceed(): void
{
    if (trim((string) fgets(STDIN)) !== 'continue') {
        throw new RuntimeException('Missing deterministic barrier release.');
    }
}
function verify(bool $result, string $message): void
{
    if (! $result) {
        throw new RuntimeException($message);
    }
}

if (($argv[1] ?? '') === '--worker') {
    $mode = $argv[2];
    $id = (int) $argv[3];
    try {
        if ($mode === 'login') {
            $user = User::findOrFail($id);
            Event::listen(Validated::class, function () {
                signal('credentials-validated');
                proceed();
            });
            $kernel = app(Illuminate\Contracts\Http\Kernel::class);
            $response = $kernel->handle(Request::create('/login', 'POST', ['email' => $user->email, 'password' => 'fixture-original-password']));
            verify(! str_contains((string) $response->headers->get('Location'), 'dashboard'), 'Stale login reached dashboard');
            verify(! Auth::check(), 'Stale login retained authentication');
            signal('ok');
        } elseif ($mode === 'update') {
            // Capture the request's actor/target snapshots before entering the mutation.
            $actor = User::findOrFail($id);
            $target = User::findOrFail((int) $argv[4]);
            $announced = false;
            DB::connection()->beforeExecuting(function ($sql) use (&$announced) {
                if (! $announced && str_contains($sql, 'rbac_state')) {
                    $announced = true;
                    signal('attempting-lock');
                }
            });
            app(UserAccounts::class)->update($actor, $target, $actor->auth_version, ['password' => 'forbidden-concurrency-password', 'name' => 'Must not persist']);
            signal('unexpected-update');
        } elseif ($mode === 'demote') {
            $announced = false;
            DB::connection()->beforeExecuting(function ($sql) use (&$announced) {
                if (! $announced && str_contains($sql, 'rbac_state')) {
                    $announced = true;
                    signal('attempting-lock');
                }
            });
            User::findOrFail($id)->forceFill(['is_admin' => false])->save();
            signal('unexpected-demotion');
        } elseif ($mode === 'reset') {
            $user = User::findOrFail($id);
            $token = Password::createToken($user);
            $status = Password::reset(['email' => $user->email, 'token' => $token, 'password' => 'fixture-recovery-password', 'password_confirmation' => 'fixture-recovery-password'], fn (User $u) => $u->forceFill(['password' => Hash::make('fixture-recovery-password')])->save());
            verify($status === Password::PASSWORD_RESET, 'Recovery failed');
            signal('ok');
        } else {
            Rbac::mutate(function () use ($mode, $id) {
                if ($mode === 'demote-held') {
                    User::findOrFail($id)->forceFill(['is_admin' => false])->save();
                } elseif ($mode === 'promote-held') {
                    Artisan::call('rbac:super-admin', ['user' => $id, '--reviewed' => true]);
                } elseif ($mode === 'revoke-held') {
                    Rbac::revoke(User::findOrFail($id));
                } else {
                    throw new RuntimeException('Unknown worker operation');
                }
                signal('lock-held');
                proceed();
            });
            signal('ok');
        }
    } catch (ValidationException|AuthorizationException|AuthenticationException $e) {
        signal('blocked:'.class_basename($e));
    } catch (Throwable $e) {
        fwrite(STDERR, $e::class.': '.$e->getMessage()."\n");
        exit(1);
    }
    exit(0);
}

function worker(string $mode, int $id, ?int $target = null): array
{
    $args = [PHP_BINARY, __FILE__, '--worker', $mode, (string) $id];
    if ($target !== null) {
        $args[] = (string) $target;
    }
    $process = proc_open($args, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, base_path());
    verify(is_resource($process), 'Cannot start independent PHP worker');
    stream_set_timeout($pipes[1], 45);

    return [$process, $pipes];
}
function expectSignal(array $worker, string $expected): void
{
    $actual = trim((string) fgets($worker[1][1]));
    verify($actual === $expected, "Expected '$expected', received '$actual'. ".($actual === '' ? stream_get_contents($worker[1][2]) : ''));
}
function release(array $worker): void
{
    fwrite($worker[1][0], "continue\n");
    fflush($worker[1][0]);
}
function finish(array $worker): void
{
    fclose($worker[1][0]);
    fclose($worker[1][1]);
    $errors = stream_get_contents($worker[1][2]);
    fclose($worker[1][2]);
    verify(proc_close($worker[0]) === 0, 'Worker failed: '.$errors);
}
function fixture(): User
{
    return User::factory()->create(['email' => Str::uuid().'@concurrency.test', 'password' => Hash::make('fixture-original-password')]);
}
function rootFixture(): User
{
    $user = fixture();
    Artisan::call('rbac:super-admin', ['user' => $user->id, '--reviewed' => true]);

    return $user->fresh();
}

verify(DB::getDriverName() === 'mysql', 'MySQL/MariaDB driver is required');
verify(User::count() === 0, 'Use a fresh migrated database; this runner never clears existing accounts');
CompanyDetails::create(['company_name' => 'Isolated concurrency fixtures', 'brand_name' => 'Gold-Cheers']);
$a = rootFixture();
$b = rootFixture();
$first = worker('demote-held', $a->id);
expectSignal($first, 'lock-held');
$second = worker('demote', $b->id);
expectSignal($second, 'attempting-lock');
release($first);
expectSignal($first, 'ok');
expectSignal($second, 'blocked:ValidationException');
finish($first);
finish($second);
verify(Rbac::activeSupers() === 1 && $b->fresh()->is_admin && ! $a->fresh()->is_admin, 'Last-root protection failed');
signal('PASS: competing last-root demotions serialize; exactly one active root remains');

$actor = fixture();
app(RbacAdministration::class)->assign($b->fresh(), $actor, ['roles' => [Role::findByName('Administrator')->id], 'cms_access' => true, 'is_active' => true]);
$target = fixture();
$first = worker('promote-held', $target->id);
expectSignal($first, 'lock-held');
$second = worker('update', $actor->id, $target->id);
expectSignal($second, 'attempting-lock');
release($first);
expectSignal($first, 'ok');
expectSignal($second, 'blocked:AuthorizationException');
finish($first);
finish($second);
verify(Rbac::isSuper($target->fresh()) && Hash::check('fixture-original-password', $target->fresh()->password), 'Promotion race changed credentials');
signal('PASS: committed target promotion blocks a waiting lower-privilege credential update');

$target = fixture();
$first = worker('revoke-held', $actor->id);
expectSignal($first, 'lock-held');
$second = worker('update', $actor->id, $target->id);
expectSignal($second, 'attempting-lock');
release($first);
expectSignal($first, 'ok');
expectSignal($second, 'blocked:AuthenticationException');
finish($first);
finish($second);
verify(Hash::check('fixture-original-password', $target->fresh()->password), 'Revoked actor changed target');
signal('PASS: actor revocation blocks a waiting request carrying its previous authentication version');

$login = worker('login', $b->id);
expectSignal($login, 'credentials-validated');
$reset = worker('reset', $b->id);
expectSignal($reset, 'ok');
finish($reset);
release($login);
expectSignal($login, 'ok');
finish($login);
verify(Hash::check('fixture-recovery-password', $b->fresh()->password), 'Recovery credentials overwritten');
signal('PASS: password-broker reset supersedes validated in-flight login across independent connections');
// The same engine must also roll back deletion and metadata changes when audit persistence fails.
$audited = fixture();
app(RbacAdministration::class)->assign($b->fresh(), $audited, ['roles' => [Role::findByName('Editor')->id], 'cms_access' => true, 'is_active' => true]);
$audited->refresh();
$nonce = $audited->auth_version;
$logs = DB::table('security_audit_logs')->count();
DB::unprepared("CREATE TRIGGER rbac_test_audit_failure BEFORE INSERT ON security_audit_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'synthetic audit failure'");
try {
    try {
        $audited->delete();
        throw new RuntimeException('Deletion should fail on audit error');
    } catch (QueryException $e) {
        verify(User::findOrFail($audited->id)->roles()->where('name', 'Editor')->exists(), 'Deletion rollback lost membership');
        verify(DB::table('security_audit_logs')->count() === $logs, 'Deletion rollback changed audit history');
    }
    $role = Role::findByName('Editor');
    $permissions = $role->permissions()->count();
    try {
        app(RbacAdministration::class)->role($b->fresh(), $role, ['name' => 'Editor', 'description' => 'Must roll back', 'permissions' => []]);
        throw new RuntimeException('Role update should fail on audit error');
    } catch (QueryException $e) {
        verify($role->fresh()->description === null && $role->fresh()->permissions()->count() === $permissions, 'Role metadata/permission rollback failed');
        verify(User::findOrFail($audited->id)->auth_version === $nonce, 'Role audit failure partially revoked sessions');
    }
} finally {
    DB::unprepared('DROP TRIGGER rbac_test_audit_failure');
}
signal('PASS: MariaDB audit failures roll back user deletion, memberships, metadata, permissions and nonce changes');
$rolesBeforeRepair = Role::count();
$membershipsBeforeRepair = DB::table('model_has_roles')->count();
DB::table('rbac_state')->delete();
verify(! Rbac::available(), 'Missing state did not fail closed');
Artisan::call('rbac:repair-state', ['--reviewed' => true]);
verify(User::where('is_admin', true)->count() === 0, 'Repair retained CMS privileges');
verify(Role::count() === $rolesBeforeRepair && DB::table('model_has_roles')->count() === $membershipsBeforeRepair, 'Repair lost role data');
Artisan::call('rbac:super-admin', ['user' => $b->id, '--reviewed' => true]);
Artisan::call('rbac:enforce', ['--reviewed' => true]);
verify(Rbac::isSuper($b->fresh()) && (bool) Rbac::state()->enforced, 'Reviewed recovery/bootstrap failed');
Artisan::call('rbac:rollback', ['--reviewed' => true]);
verify(User::where('is_admin', true)->count() === 0 && ! Rbac::state()->enforced, 'Operational rollback retained managed CMS privileges');
verify(Role::count() === $rolesBeforeRepair && DB::table('model_has_roles')->count() === $membershipsBeforeRepair, 'Operational rollback lost assignments');
signal('PASS: missing-state repair, reviewed bootstrap, enforcement and operational rollback retain data and fail closed');
signal('Database: '.DB::selectOne('select version() as version')->version.'; isolation: '.DB::selectOne('select @@tx_isolation as isolation_level')->isolation_level);
