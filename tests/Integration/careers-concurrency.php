<?php

use App\Models\Career;
use App\Models\CareerApplication;
use App\Models\CareerSubmissionReceipt;
use App\Models\Notification;
use App\Models\Role;
use App\Models\User;
use App\Security\Rbac;
use App\Services\Careers\Access;
use App\Services\Careers\Applications;
use App\Services\Careers\Vacancies;
use App\Services\RbacAdministration;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\ConcurrencyFailure;
use Tests\Support\ConcurrencyRunner;
use Tests\Support\ConcurrencyScenarios;

require_once dirname(__DIR__).'/Support/ConcurrencyRunner.php';
require_once dirname(__DIR__).'/Support/ConcurrencyScenarios.php';
$runner = new ConcurrencyRunner('careers', ConcurrencyScenarios::for('careers'), ($argv[1] ?? '') === '--worker');
$runner->run(function () use ($runner, $argv) {
    if (getenv('RBAC_CONCURRENCY_TEST') !== '1' || getenv('APP_ENV') !== 'testing' || getenv('DB_CONNECTION') !== 'mysql' || getenv('DB_HOST') !== '127.0.0.1' || ! str_starts_with((string) getenv('DB_DATABASE'), 'gc_rbac_')) {
        throw new ConcurrencyFailure('Fresh isolated local gc_rbac_* MariaDB database required.');
    }
    require dirname(__DIR__, 2).'/vendor/autoload.php';
    $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    function ccSignal(string $s): void
    {
        echo $s."\n";
        flush();
    }
    function ccVerify(bool $v, string $s): void
    {
        if (! $v) {
            throw new ConcurrencyFailure($s);
        }
    }
    function ccProceed(): void
    {
        ccVerify(ConcurrencyRunner::current()->readLine(STDIN) === 'continue', 'Missing barrier release');
    }
    function ccSubmit(int $job, string $key): void
    {
        $p = tempnam(sys_get_temp_dir(), 'gc-career-pdf-');
        file_put_contents($p, '%PDF-1.4 synthetic private resume');
        try {
            app(Applications::class)->submit($job, $key, ['full_name' => 'Synthetic concurrent applicant', 'email' => 'concurrent@example.test', 'phone' => '000', 'address' => 'Synthetic address'], ['resume_path' => new UploadedFile($p, 'resume.pdf', null, null, true)]);
        } finally {
            unlink($p);
        }
    }
    if (($argv[1] ?? '') === '--worker') {
        [$mode,$jobId,$appId,$actorId,$key] = array_slice($argv, 2);
        $actor = User::findOrFail((int) $actorId);
        $epoch = $actor->auth_version;
        $job = Career::findOrFail((int) $jobId);
        $record = (int) $appId ? CareerApplication::findOrFail((int) $appId) : null;
        $version = $record ? Access::version($record) : Access::version($job);
        try {
            if (str_ends_with($mode, '-held')) {
                Rbac::mutate(function () use ($mode, $actor, $epoch, $job, $record, $version, $key) {
                    match ($mode) {
                        'submit-held' => ccSubmit($job->id, $key),'delete-job-held' => app(Vacancies::class)->delete($actor, $epoch, $job->id, $version),'update-held' => app(Applications::class)->update($actor, $epoch, $record->id, $version, ['status' => 'on-hold']),'delete-held' => app(Applications::class)->delete($actor, $epoch, $record->id, $version),'revoke-held' => Rbac::revoke($actor),'role-held' => app(RbacAdministration::class)->assign(User::whereHas('roles', fn ($q) => $q->where('name', 'Super Admin'))->firstOrFail(), $actor, ['roles' => [Role::findByName('Viewer')->id], 'cms_access' => true, 'is_active' => true]),default => throw new ConcurrencyFailure('Unknown held mode')
                    };
                    ccSignal('held');
                    ccProceed();
                });
                ccSignal('ok');
            } else {
                $announced = false;
                DB::connection()->beforeExecuting(function ($sql) use (&$announced, $mode) {
                    if (! $announced && $mode === 'submit-staged' && str_starts_with(strtolower($sql), 'insert') && str_contains($sql, 'document_file_tasks')) {
                        $announced = true;
                        ccSignal('staging');
                        ccProceed();
                    } elseif (! $announced && $mode !== 'submit-staged' && str_contains($sql, 'rbac_state') && str_contains(strtolower($sql), 'for update')) {
                        $announced = true;
                        ccSignal('attempting');
                    }
                });
                match ($mode) {
                    'submit','submit-staged' => ccSubmit($job->id, $key),'delete-job' => app(Vacancies::class)->delete($actor, $epoch, $job->id, $version),'update' => app(Applications::class)->update($actor, $epoch, $record->id, $version, ['status' => 'approved']),'delete' => app(Applications::class)->delete($actor, $epoch, $record->id, $version),'download' => app(Applications::class)->download($actor, $epoch, $record->id, 'resume_path'),default => throw new ConcurrencyFailure('Unknown pending mode')
                };
                ccSignal('ok');
            }
        } catch (AuthenticationException|AuthorizationException $e) {
            ccSignal('blocked:'.class_basename($e));
        } catch (ValidationException) {
            ccSignal('blocked:validation');
        } catch (ModelNotFoundException) {
            ccSignal('blocked:404');
        } catch (HttpException $e) {
            ccSignal('blocked:'.$e->getStatusCode());
        }

        return;
    }
    function ccWorker(string $mode, int $job, int $app, int $actor, string $key): array
    {
        $p = proc_open([PHP_BINARY, __FILE__, '--worker', $mode, (string) $job, (string) $app, (string) $actor, $key], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, base_path());

        return ConcurrencyRunner::current()->track($p, $pipes);
    }
    function ccExpect(array $w, string $s): void
    {
        $actual = ConcurrencyRunner::current()->readLine($w[1][1]);
        ccVerify($actual === $s, "Expected $s; got $actual");
    }
    function ccRelease(array $w): void
    {
        fwrite($w[1][0], "continue\n");
        fflush($w[1][0]);
    }
    ccVerify(DB::getDriverName() === 'mysql' && User::count() === 0, 'Use an empty migrated isolated database; runner never clears accounts');
    $root = User::factory()->create();
    Artisan::call('rbac:super-admin', ['user' => $root->id, '--reviewed' => true]);
    $root->refresh();
    $role = app(RbacAdministration::class)->role($root, null, ['name' => 'Recruitment concurrency', 'permissions' => ['applications.update', 'applications.download', 'careers.update']]);
    $staff = User::factory()->create();
    app(RbacAdministration::class)->assign($root, $staff, ['roles' => [$role->id], 'cms_access' => true, 'is_active' => true]);
    foreach (ConcurrencyScenarios::for('careers') as $case) {
        $runner->begin($case);
        $staff->refresh();
        $job = Career::create(['uuid' => Str::uuid(), 'career_title' => 'Synthetic vacancy', 'slug' => 'concurrent-'.Str::uuid(), 'career_description' => '<p>Synthetic position.</p>', 'status' => 'open'])->fresh();
        $key = hash('sha256', $case.':'.$job->id);
        $app = null;
        if (str_starts_with($case, 'application.')) {
            $path = 'resumes/'.Str::uuid().'.pdf';
            Storage::disk('local')->put($path, '%PDF-1.4 synthetic historical document');
            $app = CareerApplication::create(['career_id' => $job->id, 'full_name' => 'Synthetic existing applicant', 'email' => 'existing@example.test', 'resume_path' => $path])->fresh();
        }
        if ($case === 'vacancy.close-staged') {
            $before = Storage::disk('local')->allFiles('resumes');
            $w = ccWorker('submit-staged', $job->id, 0, $root->id, $key);
            ccExpect($w, 'staging');
            app(Vacancies::class)->save($root, $root->auth_version, $job->id, ['status' => 'closed'], Access::version($job));
            ccRelease($w);
            ccExpect($w, 'blocked:404');
            $runner->finish($w);
            ccVerify(CareerApplication::where('career_id', $job->id)->count() === 0, 'Closed job accepted application');
            $after = Storage::disk('local')->allFiles('resumes');
            sort($before);
            sort($after);
            ccVerify($before === $after, 'Rejected staging orphaned a file');
        } else {
            [$held,$pending,$expected] = match ($case) {
                'vacancy.delete-submit' => ['delete-job-held', 'submit', 'blocked:404'],'vacancy.submit-delete' => ['submit-held', 'delete-job', 'blocked:validation'],'receipt.duplicate' => ['submit-held', 'submit', 'ok'],'application.stale-status' => ['update-held', 'update', 'blocked:409'],'application.revoked-session' => ['revoke-held', 'update', 'blocked:AuthenticationException'],'application.revoked-role' => ['role-held', 'update', 'blocked:AuthenticationException'],'application.delete-update' => ['delete-held', 'update', 'blocked:404'],'application.download-revoked' => ['revoke-held', 'download', 'blocked:AuthenticationException'],'application.double-delete' => ['delete-held', 'delete', 'blocked:404']
            };
            $limited = in_array($case, ['application.revoked-session', 'application.revoked-role', 'application.download-revoked']);
            $actor = $limited ? $staff : $root;
            $first = ccWorker($held, $job->id, $app?->id ?? 0, $actor->id, $key);
            ccExpect($first, 'held');
            $second = ccWorker($pending, $job->id, $app?->id ?? 0, $actor->id, $key);
            ccExpect($second, 'attempting');
            ccRelease($first);
            ccExpect($first, 'ok');
            ccExpect($second, $expected);
            $runner->finish($first);
            $runner->finish($second);
            if (in_array($case, ['receipt.duplicate', 'vacancy.submit-delete'])) {
                ccVerify(CareerApplication::where('career_id', $job->id)->count() === 1, 'Duplicate or lost accepted application');
                ccVerify(CareerSubmissionReceipt::where('career_id', $job->id)->count() === 1, 'Duplicate or missing receipt');
                $a = CareerApplication::where('career_id', $job->id)->first();
                ccVerify(Notification::where('link', route('applications.show', $a->id, absolute: false))->count() === 1, 'Duplicate notification');
            } elseif ($case === 'application.stale-status') {
                ccVerify($app->fresh()->status === 'on-hold', 'Stale status persisted');
            } elseif (in_array($case, ['application.delete-update', 'application.double-delete'])) {
                ccVerify($app->fresh() === null && ! Storage::disk('local')->exists($app->resume_path), 'Deletion or file cleanup failed');
            } elseif ($limited) {
                ccVerify($app->fresh()->status === 'pending', 'Revoked operation persisted');
            }
            if ($case === 'application.revoked-role') {
                app(RbacAdministration::class)->assign($root, $staff->fresh(), ['roles' => [$role->id], 'cms_access' => true, 'is_active' => true]);
            }
        }
        $runner->pass($case, 'Independent transactions and explicit held/staging barriers verified');
    }
    ccSignal('Database: '.DB::selectOne('select version() as version')->version.'; isolation: '.DB::selectOne('select @@tx_isolation as isolation_level')->isolation_level);
});
