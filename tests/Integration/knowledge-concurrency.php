<?php

use App\Models\Faq;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeCategory;
use App\Models\User;
use App\Security\Rbac;
use App\Services\Knowledge\Categories;
use App\Services\Knowledge\Publishing;
use App\Services\RbacAdministration;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\ConcurrencyFailure;
use Tests\Support\ConcurrencyRunner;
use Tests\Support\ConcurrencyScenarios;

require_once dirname(__DIR__).'/Support/ConcurrencyRunner.php';
require_once dirname(__DIR__).'/Support/ConcurrencyScenarios.php';
$runner = new ConcurrencyRunner('knowledge', ConcurrencyScenarios::for('knowledge'), ($argv[1] ?? '') === '--worker');
$runner->run(function () use ($runner, $argv) {
    if (getenv('RBAC_CONCURRENCY_TEST') !== '1' || getenv('APP_ENV') !== 'testing' || getenv('DB_CONNECTION') !== 'mysql' || getenv('DB_HOST') !== '127.0.0.1' || ! str_starts_with((string) getenv('DB_DATABASE'), 'gc_rbac_')) {
        throw new ConcurrencyFailure('Isolated local gc_rbac_* database required.');
    }
    require dirname(__DIR__, 2).'/vendor/autoload.php';
    $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    function kcSignal(string $s): void
    {
        echo $s."\n";
        flush();
    }
    function kcVerify(bool $value, string $message): void
    {
        if (! $value) {
            throw new ConcurrencyFailure($message);
        }
    }
    function kcProceed(): void
    {
        kcVerify(ConcurrencyRunner::current()->readLine(STDIN) === 'continue', 'Missing barrier release');
    }
    function kcQuery(string $kind)
    {
        return $kind === 'faq' ? Faq::query() : KnowledgeArticle::query();
    }
    function kcData($record): array
    {
        return array_merge($record->only($record->getFillable()), ['_version' => $record->version, 'article_ids' => [], 'faq_ids' => []]);
    }
    if (($argv[1] ?? '') === '--worker') {
        [$mode,$kind,$actorId,$id,$other] = array_slice($argv, 2);
        $actor = User::findOrFail((int) $actorId);
        $epoch = $actor->auth_version;
        try {
            $categoryMode = in_array($mode, ['cycle-held', 'cycle', 'visibility']);
            $record = $categoryMode ? KnowledgeCategory::findOrFail((int) $id) : kcQuery($kind)->findOrFail((int) $id);
            $data = $categoryMode ? [] : kcData($record);
            if (str_ends_with($mode, '-held')) {
                $work = function () use ($mode, $kind, $actor, $epoch, $record, $data, $other) {
                    if ($mode === 'link-held') {
                        app(Publishing::class)->save($kind, $actor, $epoch, $record->id, array_replace($data, [$kind === 'faq' ? 'article_ids' : 'faq_ids' => [(int) $other]]));
                    } elseif ($mode === 'revoke-held') {
                        Rbac::revoke($actor);
                    } elseif ($mode === 'cycle-held') {
                        app(Categories::class)->save($actor, $epoch, $record->id, ['_version' => $record->version, 'parent_id' => (int) $other]);
                    } else {
                        app(Publishing::class)->save($kind, $actor, $epoch, $record->id, array_replace($data, ['status' => 'published', $kind === 'faq' ? 'answer' : 'content' => '<p>First committed publication.</p>']));
                    }
                    kcSignal('lock-held');
                    kcProceed();
                };
                if ($mode === 'row-held') {
                    DB::transaction(function () use ($kind, $record) {
                        $r = kcQuery($kind)->whereKey($record->id)->lockForUpdate()->firstOrFail();
                        $r->update(['status' => 'published', 'published_at' => now(), $kind === 'faq' ? 'answer' : 'content' => '<p>First committed publication.</p>', 'version' => $r->version + 1]);
                        kcSignal('lock-held');
                        kcProceed();
                    });
                } else {
                    Rbac::mutate($work);
                }
            } else {
                $announced = false;
                DB::connection()->beforeExecuting(function ($sql) use (&$announced, $mode, $kind) {
                    $table = $mode === 'row' ? ($kind === 'faq' ? 'faqs' : 'knowledge_articles') : 'rbac_state';
                    if (! $announced && str_contains($sql, $table) && str_contains(strtolower($sql), 'for update')) {
                        $announced = true;
                        kcSignal('attempting-lock');
                    }
                });
                if ($mode === 'cycle') {
                    app(Categories::class)->save($actor, $epoch, $record->id, ['_version' => $record->version, 'parent_id' => (int) $other]);
                } elseif ($mode === 'visibility') {
                    app(Categories::class)->save($actor, $epoch, $record->id, ['_version' => $record->version, 'is_visible' => false]);
                } else {
                    app(Publishing::class)->save($kind, $actor, $epoch, $record->id, array_replace($data, ['status' => 'draft', $kind === 'faq' ? 'question' : 'title' => 'Pending stale edit']));
                }
            }
            kcSignal('ok');
        } catch (AuthenticationException|AuthorizationException|ValidationException $e) {
            kcSignal('blocked:'.class_basename($e));
        } catch (HttpException $e) {
            kcSignal('blocked:'.$e->getStatusCode());
        }

        return;
    }
    function kcWorker(string $mode, string $kind, int $actor, int $id, int $other = 0): array
    {
        $p = proc_open([PHP_BINARY, __FILE__, '--worker', $mode, $kind, (string) $actor, (string) $id, (string) $other], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, base_path());

        return ConcurrencyRunner::current()->track($p, $pipes);
    }
    function kcExpect(array $worker, string $expected): void
    {
        $actual = ConcurrencyRunner::current()->readLine($worker[1][1]);
        kcVerify($actual === $expected, "Expected $expected; got $actual");
    }
    function kcRace(array $first, array $second, string $expected): void
    {
        kcExpect($second, 'attempting-lock');
        fwrite($first[1][0], "continue\n");
        fflush($first[1][0]);
        kcExpect($first, 'ok');
        kcExpect($second, $expected);
        ConcurrencyRunner::current()->finish($first);
        ConcurrencyRunner::current()->finish($second);
    }
    kcVerify(DB::getDriverName() === 'mysql' && User::count() === 0, 'Fresh isolated MariaDB database required; runner never clears accounts');
    $root = User::factory()->create();
    Artisan::call('rbac:super-admin', ['user' => $root->id, '--reviewed' => true]);
    $root->refresh();
    $role = app(RbacAdministration::class)->role($root, null, ['name' => 'Knowledge concurrent editor', 'permissions' => ['knowledge.update', 'faqs.update', 'knowledge.categories']]);
    $writer = User::factory()->create();
    app(RbacAdministration::class)->assign($root, $writer, ['roles' => [$role->id], 'cms_access' => true, 'is_active' => true]);
    $category = app(Categories::class)->save($root, $root->auth_version, null, ['name' => 'Concurrency', 'slug' => 'concurrency', 'is_visible' => true]);
    foreach (['article', 'faq'] as $kind) {
        foreach (['draft', 'conflict', 'revoked', 'row'] as $case) {
            $runner->begin($kind.'.'.$case);
            $writer->refresh();
            $record = app(Publishing::class)->save($kind, $root, $root->auth_version, null, ['category_id' => $category->id, 'title' => 'Original', 'question' => 'Original?', 'slug' => 'test-'.Str::uuid(), 'excerpt' => 'Original excerpt', 'content' => '<p>Original body.</p>', 'answer' => '<p>Original answer.</p>', 'status' => 'draft', 'is_public' => true]);
            $first = kcWorker($case === 'revoked' ? 'revoke-held' : ($case === 'row' ? 'row-held' : 'publish-held'), $kind, $case === 'revoked' ? $writer->id : $root->id, $record->id);
            kcExpect($first, 'lock-held');
            $second = kcWorker($case === 'revoked' ? 'draft' : $case, $kind, $case === 'conflict' ? $root->id : $writer->id, $record->id);
            kcRace($first, $second, match ($case) {
                'conflict' => 'blocked:409','revoked' => 'blocked:AuthenticationException',default => 'blocked:AuthorizationException'
            });
            $record->refresh();
            kcVerify(($record->title ?? $record->question) === ($kind === 'faq' ? 'Original?' : 'Original'), 'Denied edit persisted');
            kcVerify($record->status === ($case === 'revoked' ? 'draft' : 'published'), 'Publication lost');
            $runner->pass($kind.'.'.$case, 'Separate connections, held transaction and observed lock attempt');
        }
    }
    $runner->begin('category.cycle');
    $a = app(Categories::class)->save($root, $root->auth_version, null, ['name' => 'A', 'slug' => 'category-a']);
    $b = app(Categories::class)->save($root, $root->auth_version, null, ['name' => 'B', 'slug' => 'category-b']);
    $first = kcWorker('cycle-held', 'article', $root->id, $a->id, $b->id);
    kcExpect($first, 'lock-held');
    $second = kcWorker('cycle', 'article', $root->id, $b->id, $a->id);
    kcRace($first, $second, 'blocked:ValidationException');
    kcVerify($a->fresh()->parent_id === $b->id && $b->fresh()->parent_id === null, 'Category cycle persisted');
    $runner->pass('category.cycle', 'Competing parent changes serialize without forming a cycle');
    $runner->begin('category.visibility');
    $record = KnowledgeArticle::where('status', 'draft')->firstOrFail();
    $first = kcWorker('publish-held', 'article', $root->id, $record->id);
    kcExpect($first, 'lock-held');
    $second = kcWorker('visibility', 'article', $writer->id, $category->id);
    kcRace($first, $second, 'blocked:AuthorizationException');
    kcVerify($category->fresh()->is_visible, 'Category editor hid newly approved content');
    $runner->pass('category.visibility', 'Current descendant publication requires publish authority');
    foreach (['article', 'faq'] as $opposite) {
        $scenario = 'relation.'.$opposite.'-stale';
        $runner->begin($scenario);
        $records = [];
        foreach (['article', 'faq'] as $kind) {
            $records[$kind] = app(Publishing::class)->save($kind, $root, $root->auth_version, null, ['category_id' => $category->id, 'title' => 'Original', 'question' => 'Original?', 'slug' => 'relation-'.Str::uuid(), 'excerpt' => 'Original excerpt', 'content' => '<p>Original body.</p>', 'answer' => '<p>Original answer.</p>', 'status' => 'draft', 'is_public' => true]);
        }
        $source = $opposite === 'article' ? 'faq' : 'article';
        $first = kcWorker('link-held', $source, $root->id, $records[$source]->id, $records[$opposite]->id);
        kcExpect($first, 'lock-held');
        $second = kcWorker('draft', $opposite, $root->id, $records[$opposite]->id);
        kcRace($first, $second, 'blocked:409');
        kcVerify($records[$opposite]->fresh()->version === 2, 'Opposite editor was not invalidated');
        kcVerify($records['article']->faqs()->whereKey($records['faq']->id)->exists(), 'Stale opposite edit lost shared link');
        $runner->pass($scenario, 'Competing opposite-side link edit rejected after held shared-pivot change');
    }
    kcSignal('Database: '.DB::selectOne('select version() as version')->version.'; isolation: '.DB::selectOne('select @@tx_isolation as isolation_level')->isolation_level);
});
