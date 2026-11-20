<?php

use App\Models\CompanyDetails;
use App\Models\User;
use App\Security\Rbac;
use App\Services\Branding\CompanyProfile;
use App\Services\RbacAdministration;
use App\Services\Website\ProcessingFailure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\BrandingFixtures as BF;
use Tests\Support\ConcurrencyFailure;
use Tests\Support\ConcurrencyRunner;
use Tests\Support\ConcurrencyScenarios;
use Tests\Support\MariaDbLockObserver;

require_once dirname(__DIR__).'/Support/ConcurrencyRunner.php';
require_once dirname(__DIR__).'/Support/ConcurrencyScenarios.php';
$runner = new ConcurrencyRunner('branding', ConcurrencyScenarios::for('branding'), ($argv[1] ?? '') === '--worker');
$runner->run(function () use ($runner, $argv) {
    if (getenv('RBAC_CONCURRENCY_TEST') !== '1' || getenv('APP_ENV') !== 'testing' || getenv('MAIL_MAILER') !== 'array' || getenv('DB_CONNECTION') !== 'mysql' || getenv('DB_HOST') !== '127.0.0.1' || ! str_starts_with((string) getenv('DB_DATABASE'), 'gc_rbac_branding_') || ! str_starts_with((string) getenv('BRANDING_TEST_ROOT'), '/tmp/gc-branding-mariadb-')) {
        throw new ConcurrencyFailure('Isolated local branding database/root and array mail required.');
    }
    require dirname(__DIR__, 2).'/vendor/autoload.php';
    $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    config(['filesystems.disks.public.root' => getenv('BRANDING_TEST_ROOT')]);
    Storage::forgetDisk('public');
    if (! is_dir(getenv('BRANDING_TEST_ROOT')) && ! mkdir(getenv('BRANDING_TEST_ROOT'), 0755, true)) {
        throw new ConcurrencyFailure('Test storage unavailable.');
    }
    function bcSay(string $s): void
    {
        echo $s."\n";
        flush();
    }
    function bcCheck(bool $ok, string $s): void
    {
        if (! $ok) {
            throw new ConcurrencyFailure($s);
        }
    }
    function bcProceed(): void
    {
        bcCheck(ConcurrencyRunner::current()->readLine(STDIN) === 'continue', 'Missing barrier release');
    }
    if (($argv[1] ?? '') === '--worker') {
        [$mode,$actorId,$field] = array_slice($argv, 2);
        $connectionId = (int) DB::selectOne('SELECT CONNECTION_ID() AS id')->id;
        $actor = User::findOrFail($actorId);
        $epoch = $actor->auth_version;
        $profile = CompanyDetails::first();
        $version = CompanyProfile::version($profile);
        $files = match ($field) {
            'logo' => ['logo_path' => BF::upload()], 'favicon' => ['favicon_path' => BF::upload('icon.ico', BF::ico('dib'))],default => []
        };
        try {
            if ($mode === 'held') {
                Rbac::mutate(function () use ($actor, $epoch, $version, $files) {
                    app(CompanyProfile::class)->save($actor, $epoch, $version, ['company_name' => 'Held company update', 'brand_name' => 'Held branding'], $files);
                    bcSay('held');
                    bcProceed();
                });
                bcSay('ok');
            } else {
                $locks = 0;
                DB::connection()->beforeExecuting(function ($sql) use (&$locks, $mode, $connectionId) {
                    if (str_contains($sql, 'rbac_state') && str_contains(strtolower($sql), 'for update')) {
                        $locks++;
                        if ($mode === 'staged' && $locks === 2) {
                            bcSay('staged');
                            bcProceed();
                        } elseif ($mode !== 'staged' && $locks === 1) {
                            bcSay('attempting:'.$connectionId);
                        }
                    }
                });
                app(CompanyProfile::class)->save($actor, $epoch, $version, ['company_name' => 'Pending company update'], $files);
                bcSay('ok');
            }
        } catch (AuthenticationException|AuthorizationException $e) {
            bcSay('blocked:'.class_basename($e));
        } catch (HttpException $e) {
            bcSay('blocked:'.$e->getStatusCode());
        } catch (ProcessingFailure) {
            bcSay('blocked:storage');
        }

        return;
    }
    function bcWorker(string $mode, User $actor, string $field): array
    {
        $p = proc_open([PHP_BINARY, __FILE__, '--worker', $mode, (string) $actor->id, $field], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, base_path());

        return ConcurrencyRunner::current()->track($p, $pipes);
    }
    function bcExpect(array $w, string $expected): ?int
    {
        $got = ConcurrencyRunner::current()->readLine($w[1][1]);
        if ($expected === 'attempting') {
            bcCheck((bool) preg_match('/^attempting:([0-9]+)$/D', $got, $m), 'Missing waiter connection ID');

            return (int) $m[1];
        }
        bcCheck($got === $expected, "Expected $expected; got $got");

        return null;
    }
    function bcRelease(array $w): void
    {
        fwrite($w[1][0], "continue\n");
        fflush($w[1][0]);
    }
    bcCheck(DB::getDriverName() === 'mysql' && User::count() === 0 && CompanyDetails::count() === 0 && Storage::disk('public')->allFiles() === [], 'Empty migrated synthetic database/storage required; never clears records.');
    $root = User::factory()->create(['email' => Str::uuid().'@branding.test']);
    Artisan::call('rbac:super-admin', ['user' => $root->id, '--reviewed' => true]);
    $root->refresh();
    $role = app(RbacAdministration::class)->role($root, null, ['name' => 'Branding operator', 'permissions' => ['settings.view', 'settings.update']]);
    $staff = User::factory()->create(['email' => Str::uuid().'@branding.test']);
    app(RbacAdministration::class)->assign($root, $staff, ['roles' => [$role->id], 'cms_access' => true, 'is_active' => true]);
    foreach (ConcurrencyScenarios::for('branding') as $case) {
        $runner->begin($case);
        $staff->refresh();
        $before = CompanyDetails::first();
        $oldFiles = Storage::disk('public')->allFiles('company');
        $oldBytes = [];
        foreach ($oldFiles as $path) {
            $oldBytes[$path] = hash('sha256', Storage::disk('public')->get($path));
        }
        if ($case === 'setup.concurrent-first-create') {
            $a = bcWorker('staged', $root, 'logo');
            bcExpect($a, 'staged');
            $b = bcWorker('pending', $root, 'logo');
            bcExpect($b, 'attempting');
            bcExpect($b, 'ok');
            $runner->finish($b);
            bcRelease($a);
            bcExpect($a, 'blocked:409');
            $runner->finish($a);
            bcCheck(CompanyDetails::count() === 1, 'Concurrent first creation duplicated profiles');
            $profile = CompanyDetails::first();
            app(CompanyProfile::class)->save($root, $root->auth_version, CompanyProfile::version($profile), [], ['favicon_path' => BF::upload('initial.ico', BF::ico())]);
        } elseif (in_array($case, ['record.stale-update', 'record.competing-files'])) {
            $a = bcWorker('held', $root, $case === 'record.competing-files' ? 'logo' : 'none');
            bcExpect($a, 'held');
            $b = bcWorker('pending', $root, $case === 'record.competing-files' ? 'favicon' : 'none');
            $waiter = bcExpect($b, 'attempting');
            MariaDbLockObserver::waitFor($waiter);
            bcRelease($a);
            bcExpect($a, 'ok');
            bcExpect($b, 'blocked:409');
            $runner->finish($a);
            $runner->finish($b);
            bcCheck(CompanyDetails::first()->company_name === 'Held company update', 'Stale update overwrote newer company fields');
            if ($case === 'record.competing-files') {
                bcCheck(CompanyDetails::first()->favicon_path === $before->favicon_path, 'Rejected competing replacement changed favicon');
            }
        } else {
            $limited = str_starts_with($case, 'actor.');
            $actor = $limited ? $staff : $root;
            $a = bcWorker('staged', $actor, 'logo');
            bcExpect($a, 'staged');
            $expected = 'blocked:storage';
            if ($case === 'actor.session-stage') {
                Rbac::mutate(fn () => Rbac::revoke($staff));
                $expected = 'blocked:AuthenticationException';
            } elseif ($case === 'actor.permission-stage') {
                app(RbacAdministration::class)->role($root, $role, ['name' => $role->name, 'permissions' => ['settings.view']]);
                $expected = 'blocked:AuthenticationException';
            } elseif ($case === 'files.changed-stage') {
                $new = array_values(array_diff(Storage::disk('public')->allFiles('company'), $oldFiles));
                bcCheck(count($new) === 1, 'Missing staged candidate');
                Storage::disk('public')->put($new[0], 'inert corrupted staging bytes');
            } elseif ($case === 'record.audit-rollback') {
                DB::unprepared("CREATE TRIGGER reject_branding_audit BEFORE INSERT ON security_audit_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='synthetic audit rejection'");
            } elseif ($case === 'state.duplicates') {
                Rbac::mutate(fn () => CompanyDetails::create(['company_name' => 'Synthetic legacy duplicate']));
                $expected = 'blocked:409';
            }
            bcRelease($a);
            bcExpect($a, $expected);
            $runner->finish($a);
            if ($case === 'record.audit-rollback') {
                DB::unprepared('DROP TRIGGER reject_branding_audit');
            }
            $current = CompanyDetails::findOrFail($before->id);
            bcCheck($current->getRawOriginal() === $before->getRawOriginal(), 'Rejected mutation changed existing company data');
            if ($case === 'actor.permission-stage') {
                app(RbacAdministration::class)->role($root, $role, ['name' => $role->name, 'permissions' => ['settings.view', 'settings.update']]);
            }
            if ($case === 'state.duplicates') {
                bcCheck(CompanyDetails::count() === 2, 'Duplicate state was silently consolidated or changed');
            }
        }
        foreach ($oldBytes as $path => $hash) {
            bcCheck(Storage::disk('public')->exists($path) && hash_equals($hash, hash('sha256', Storage::disk('public')->get($path))), 'Historical branding removed or changed');
        }
        $runner->pass($case, 'Separate real transactions with explicit held/staged barriers; historical hashes retained');
    }
    bcSay('Database: '.DB::selectOne('select version() as version')->version.'; isolation: '.DB::selectOne('select @@tx_isolation as isolation_level')->isolation_level);
});
