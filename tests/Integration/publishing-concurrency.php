<?php

use App\Models\Insight;
use App\Models\InsightCategory;
use App\Models\InsightTag;
use App\Models\Page;
use App\Models\Role;
use App\Models\User;
use App\Security\Rbac;
use App\Services\CmsPublishing;
use App\Services\InsightTaxonomy;
use App\Services\RbacAdministration;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
// Never migrate, clear, or connect to a remote deployment database from this runner.
use Tests\Support\ConcurrencyFailure;
use Tests\Support\ConcurrencyRunner;
use Tests\Support\ConcurrencyScenarios;

require_once dirname(__DIR__).'/Support/ConcurrencyRunner.php';
require_once dirname(__DIR__).'/Support/ConcurrencyScenarios.php';
$runner = new ConcurrencyRunner('publishing', ConcurrencyScenarios::for('publishing'), in_array($argv[1] ?? '', ['--worker', '--taxonomy-worker'], true));
$runner->run(function () use ($runner, $argv) {
    if (getenv('RBAC_CONCURRENCY_TEST') !== '1' || getenv('APP_ENV') !== 'testing' || getenv('DB_CONNECTION') !== 'mysql' || getenv('DB_HOST') !== '127.0.0.1' || ! str_starts_with((string) getenv('DB_DATABASE'), 'gc_rbac_')) {
        throw new ConcurrencyFailure('Select an isolated local gc_rbac_* test database explicitly.');
    }
    require dirname(__DIR__, 2).'/vendor/autoload.php';
    $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();

    function publishingSignal(string $message): void
    {
        echo $message."\n";
        flush();
    }
    function publishingProceed(): void
    {
        if (ConcurrencyRunner::current()->readLine(STDIN) !== 'continue') {
            throw new ConcurrencyFailure('Missing barrier release.');
        }
    }
    function publishingVerify(bool $result, string $message): void
    {
        if (! $result) {
            throw new ConcurrencyFailure($message);
        }
    }
    function publishingService(User $actor, string $module, int $id, array $data): void
    {
        app(CmsPublishing::class)->{ $module === 'pages' ? 'page' : 'insight' }($actor, $actor->auth_version, $id, $data);
    }

    function taxonomyOperation(string $operation, User $actor, string $epoch, int $id, string $name, int $reference): void
    {
        $taxonomy = app(InsightTaxonomy::class);
        $record = match ($operation) {
            'create' => new InsightCategory,
            'rename', 'delete-category' => InsightCategory::findOrFail($id),
            'delete-tag' => InsightTag::findOrFail($id),
            default => null,
        };
        $version = $record?->exists ? CmsPublishing::version($record) : null;
        if ($operation === 'revoke') {
            $root = User::whereHas('roles', fn ($query) => $query->where('name', 'Super Admin'))->firstOrFail();
            app(RbacAdministration::class)->assign($root, $actor, ['roles' => [Role::findByName('Viewer')->id], 'cms_access' => true, 'is_active' => true]);
        } elseif (str_starts_with($operation, 'delete-')) {
            $taxonomy->delete($actor, $epoch, $record, $version);
        } elseif ($operation === 'new-insight') {
            app(CmsPublishing::class)->insight($actor, $epoch, null, ['category_id' => $reference, 'title' => $name, 'content' => '<p>New content</p>']);
        } elseif ($operation === 'assign-tag') {
            app(CmsPublishing::class)->insight($actor, $epoch, $id, ['tags' => [$reference]]);
        } else {
            $taxonomy->save($actor, $epoch, $record, $name, $version);
        }
    }

    if (($argv[1] ?? '') === '--taxonomy-worker') {
        [, , $mode, $operation, $userId, $id, $name, $reference] = $argv;
        try {
            $actor = User::findOrFail((int) $userId);
            $run = fn () => taxonomyOperation($operation, $actor, (string) $actor->auth_version, (int) $id, $name, (int) $reference);
            if ($mode === 'hold') {
                Rbac::mutate(function () use ($run) {
                    $run();
                    publishingSignal('lock-held');
                    publishingProceed();
                });
            } else {
                $announced = false;
                DB::connection()->beforeExecuting(function ($sql) use (&$announced) {
                    if (! $announced && str_contains($sql, 'rbac_state') && str_contains(strtolower($sql), 'for update')) {
                        $announced = true;
                        publishingSignal('attempting-lock');
                    }
                });
                $run();
            }
            publishingSignal('ok');
        } catch (AuthenticationException|AuthorizationException $error) {
            publishingSignal('blocked:'.class_basename($error));
        } catch (ValidationException $error) {
            publishingSignal('blocked:'.array_key_first($error->errors()));
        } catch (HttpException $error) {
            publishingSignal('blocked:'.$error->getStatusCode());
        }

        return;
    }

    if (($argv[1] ?? '') === '--worker') {
        [$mode, $module, $actorId, $id] = array_slice($argv, 2);
        try {
            // Snapshots precede the security mutex, just as middleware/route binding do.
            $actor = User::findOrFail((int) $actorId);
            $record = ($module === 'pages' ? Page::query() : Insight::query())->findOrFail((int) $id);
            $token = CmsPublishing::version($record);
            if ($mode === 'row-held') {
                // Hold only the content row: verify the fresh FOR UPDATE read even
                // after another transaction has established a repeatable-read snapshot.
                DB::transaction(function () use ($module, $id) {
                    $record = ($module === 'pages' ? Page::query() : Insight::query())->whereKey((int) $id)->lockForUpdate()->firstOrFail();
                    $record->update($module === 'pages' ? ['is_active' => 1, 'page_content' => '<p>Published by first writer</p>'] : ['status' => 'published', 'content' => '<p>Published by first writer</p>']);
                    publishingSignal('lock-held');
                    publishingProceed();
                });
            } elseif (str_ends_with($mode, '-held')) {
                Rbac::mutate(function () use ($mode, $module, $actor, $id) {
                    if ($mode === 'publish-held') {
                        publishingService($actor, $module, (int) $id, $module === 'pages' ? ['is_active' => 1, 'page_content' => '<p>Published by first writer</p>'] : ['status' => 'published', 'content' => '<p>Published by first writer</p>']);
                    } elseif ($mode === 'partial-held') {
                        publishingService($actor, $module, (int) $id, $module === 'pages' ? ['page_content' => '<p>Independent edit</p>'] : ['meta_title' => 'Independent edit']);
                    } elseif ($mode === 'permission-held') {
                        $root = User::whereHas('roles', fn ($query) => $query->where('name', 'Super Admin'))->firstOrFail();
                        app(RbacAdministration::class)->assign($root, $actor, ['roles' => [Role::findByName('Viewer')->id], 'cms_access' => true, 'is_active' => true]);
                    } elseif ($mode === 'revoke-held') {
                        Rbac::revoke($actor);
                    } else {
                        throw new ConcurrencyFailure('Unknown held operation');
                    }
                    publishingSignal('lock-held');
                    publishingProceed();
                });
            } else {
                $announced = false;
                DB::connection()->beforeExecuting(function ($sql) use (&$announced, $mode, $module) {
                    $table = $mode === 'row' ? $module : 'rbac_state';
                    if (! $announced && str_contains($sql, $table) && str_contains(strtolower($sql), 'for update')) {
                        $announced = true;
                        publishingSignal($mode === 'row' ? 'attempting-record-lock' : 'attempting-lock');
                    }
                });
                $data = $module === 'pages' ? ['page_name' => 'Pending edit'] : ['title' => 'Pending edit'];
                if (in_array($mode, ['draft', 'row'])) {
                    $data += $module === 'pages' ? ['is_active' => 0, 'page_content' => '<p>Forbidden overwrite</p>'] : ['status' => 'draft', 'content' => '<p>Forbidden overwrite</p>'];
                } elseif ($mode === 'conflict') {
                    $data['_content_version'] = $token;
                } elseif ($mode !== 'partial') {
                    throw new ConcurrencyFailure('Unknown waiting operation');
                }
                publishingService($actor, $module, (int) $id, $data);
            }
            publishingSignal('ok');
        } catch (AuthenticationException|AuthorizationException $e) {
            publishingSignal('blocked:'.class_basename($e));
        } catch (HttpException $e) {
            publishingSignal('blocked:'.$e->getStatusCode());
        }

        return;
    }

    function publishingWorker(string $mode, string $module, int $actor, int $id): array
    {
        $process = proc_open([PHP_BINARY, __FILE__, '--worker', $mode, $module, (string) $actor, (string) $id], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, base_path());
        publishingVerify(is_resource($process), 'Cannot launch worker');
        $tracked = ConcurrencyRunner::current()->track($process, $pipes);
        stream_set_timeout($pipes[1], 30);

        return $tracked;
    }
    function publishingExpect(array $worker, string $expected): void
    {
        $actual = ConcurrencyRunner::current()->readLine($worker[1][1]);
        publishingVerify($actual === $expected, "Expected '$expected', received '$actual'.");
    }
    function publishingRelease(array $worker): void
    {
        fwrite($worker[1][0], "continue\n");
        fflush($worker[1][0]);
    }
    function publishingFinish(array $worker): void
    {
        ConcurrencyRunner::current()->finish($worker);
    }
    function publishingFixture(string $module)
    {
        $slug = 'fixture-'.Str::uuid();

        return $module === 'pages' ? Page::create(['page_name' => 'Original', 'slug' => $slug, 'page_content' => '<p>Original</p>', 'is_active' => 0]) : Insight::create(['uuid' => Str::uuid(), 'category_id' => InsightCategory::firstOrCreate(['name' => 'Publishing concurrency'])->id, 'title' => 'Original', 'slug' => $slug, 'content' => '<p>Original</p>', 'status' => 'draft']);
    }

    publishingVerify(DB::getDriverName() === 'mysql', 'MySQL/MariaDB required');
    publishingVerify(User::count() === 0, 'Use a fresh migrated database; this runner never clears accounts');
    $root = User::factory()->create();
    Artisan::call('rbac:super-admin', ['user' => $root->id, '--reviewed' => true]);
    $root->refresh();
    $role = app(RbacAdministration::class)->role($root, null, ['name' => 'Concurrent Draft Writer', 'permissions' => ['pages.update', 'insights.update']]);
    $writer = User::factory()->create();
    app(RbacAdministration::class)->assign($root, $writer, ['roles' => [$role->id], 'cms_access' => true, 'is_active' => true]);
    foreach (['pages', 'insights'] as $module) {
        foreach (['draft', 'conflict', 'partial', 'revoked', 'permissions', 'row'] as $case) {
            $runner->begin($module.'.'.$case);
            $record = publishingFixture($module);
            $first = publishingWorker(match ($case) {
                'partial' => 'partial-held', 'revoked' => 'revoke-held', 'permissions' => 'permission-held', 'row' => 'row-held', default => 'publish-held'
            }, $module, in_array($case, ['revoked', 'permissions']) ? $writer->id : $root->id, $record->id);
            publishingExpect($first, 'lock-held');
            $second = publishingWorker(in_array($case, ['revoked', 'permissions']) ? 'partial' : $case, $module, $case === 'conflict' ? $root->id : $writer->id, $record->id);
            publishingExpect($second, $case === 'row' ? 'attempting-record-lock' : 'attempting-lock');
            publishingRelease($first);
            publishingExpect($first, 'ok');
            publishingExpect($second, match ($case) {
                'draft', 'row' => 'blocked:AuthorizationException', 'conflict' => 'blocked:409', 'revoked', 'permissions' => 'blocked:AuthenticationException', default => 'ok'
            });
            publishingFinish($first);
            publishingFinish($second);
            $record->refresh();
            if (in_array($case, ['draft', 'conflict', 'row'])) {
                publishingVerify($module === 'pages' ? (bool) $record->is_active : $record->status === 'published', 'Pending edit unpublished committed content');
                publishingVerify(($module === 'pages' ? $record->page_content : $record->content) === '<p>Published by first writer</p>', 'Pending edit overwrote publication');
            } elseif ($case === 'partial') {
                publishingVerify(($module === 'pages' ? $record->page_content : $record->meta_title) === ($module === 'pages' ? '<p>Independent edit</p>' : 'Independent edit'), 'Partial edit lost omitted data');
            }
            publishingVerify(($module === 'pages' ? $record->page_name : $record->title) === ($case === 'partial' ? 'Pending edit' : 'Original'), 'Denied/conflicted edit persisted fields');
            if ($case === 'permissions') {
                app(RbacAdministration::class)->assign($root->fresh(), $writer->fresh(), ['roles' => [$role->id], 'cms_access' => true, 'is_active' => true]);
            }
            $runner->pass($module.'.'.$case, 'Publishing race verified across independent connections');
        }
    }
    function taxonomyWorker(string $mode, string $operation, User $actor, int $id = 0, string $name = '', int $reference = 0): array
    {
        $process = proc_open([PHP_BINARY, __FILE__, '--taxonomy-worker', $mode, $operation, (string) $actor->id, (string) $id, $name, (string) $reference], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, base_path());
        publishingVerify(is_resource($process), 'Cannot launch taxonomy worker');

        return ConcurrencyRunner::current()->track($process, $pipes);
    }

    app(RbacAdministration::class)->assign($root->fresh(), $writer->fresh(), ['roles' => [$role->id], 'cms_access' => true, 'is_active' => true]);
    foreach (['duplicate-create', 'duplicate-update', 'category-delete-assignment', 'tag-delete-assignment', 'stale-update', 'revoked'] as $case) {
        $runner->begin('taxonomy.'.$case);
        $draft = publishingFixture('insights');
        $category = InsightCategory::create(['name' => 'First '.$case]);
        $other = InsightCategory::create(['name' => 'Second '.$case]);
        $tag = InsightTag::create(['name' => 'Target '.$case]);
        $target = 'Winner '.$case;
        $pending = 'Pending '.$case;
        [$firstOperation, $secondOperation, $expected] = match ($case) {
            'duplicate-create' => [['create', $root, 0, $target], ['create', $root, 0, strtolower($target)], 'name'],
            'duplicate-update' => [['rename', $root, $category->id, $target], ['rename', $root, $other->id, $target], 'name'],
            'category-delete-assignment' => [['delete-category', $root, $category->id], ['new-insight', $root, 0, $pending, $category->id], 'category_id'],
            'tag-delete-assignment' => [['assign-tag', $root, $draft->id, '', $tag->id], ['delete-tag', $root, $tag->id], 'taxonomy'],
            'stale-update' => [['rename', $root, $category->id, $target], ['rename', $root, $category->id, $pending], '409'],
            'revoked' => [['revoke', $writer], ['rename', $writer, $category->id, $pending], 'AuthenticationException'],
        };
        $one = taxonomyWorker('hold', ...$firstOperation);
        publishingExpect($one, 'lock-held');
        $two = taxonomyWorker('wait', ...$secondOperation);
        publishingExpect($two, 'attempting-lock');
        publishingRelease($one);
        publishingExpect($one, 'ok');
        publishingExpect($two, 'blocked:'.$expected);
        publishingFinish($one);
        publishingFinish($two);

        publishingVerify($draft->fresh()?->only(['category_id', 'status', 'content']) === $draft->only(['category_id', 'status', 'content']), 'Existing article changed');
        publishingVerify($other->fresh()?->name === 'Second '.$case && $tag->fresh() !== null, 'Existing taxonomy was overwritten or removed');
        publishingVerify(! Insight::where('title', $pending)->exists() && ! InsightCategory::where('name', $pending)->exists(), 'Rejected mutation was persisted');
        if ($case === 'duplicate-create') {
            publishingVerify(InsightCategory::where('name', $target)->count() === 1, 'Duplicate category created');
            $id = InsightCategory::where('name', $target)->value('id');
            publishingVerify(DB::table('security_audit_logs')->where('action', 'insight_category.created')->where('subject', 'insight_category:'.$id)->count() === 1, 'Wrong number of audit records for committed creation');
        } elseif (in_array($case, ['duplicate-update', 'stale-update'], true)) {
            publishingVerify($category->fresh()?->name === $target, 'Winner’s taxonomy edit was lost');
            publishingVerify(DB::table('security_audit_logs')->where('action', 'insight_category.updated')->where('subject', 'insight_category:'.$category->id)->count() === 1, 'Wrong number of audit records for committed edit');
        } elseif ($case === 'category-delete-assignment') {
            publishingVerify($category->fresh() === null, 'Unused category was not deleted');
        } elseif ($case === 'tag-delete-assignment') {
            publishingVerify($draft->tags()->whereKey($tag->id)->count() === 1, 'Committed tag assignment was lost');
        } else {
            publishingVerify($category->fresh()?->name === 'First '.$case, 'Revoked writer changed taxonomy');
        }
        $runner->pass('taxonomy.'.$case, 'Independent connections verified committed taxonomy and relationship state');
    }

    publishingSignal('Database: '.DB::selectOne('select version() as version')->version.'; isolation: '.DB::selectOne('select @@tx_isolation as isolation_level')->isolation_level);

});
