<?php

use App\Models\Insight;
use App\Models\InsightCategory;
use App\Models\User;
use App\Services\CmsPublishing;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\ConcurrencyFailure;
use Tests\Support\ConcurrencyRunner;
use Tests\Support\ConcurrencyScenarios;

require_once dirname(__DIR__).'/Support/ConcurrencyRunner.php';
require_once dirname(__DIR__).'/Support/ConcurrencyScenarios.php';
$runner = new ConcurrencyRunner('insight-views', ConcurrencyScenarios::for('insight-views'), ($argv[1] ?? '') === '--worker');
$runner->run(function () use ($runner, $argv) {
    if (getenv('RBAC_CONCURRENCY_TEST') !== '1' || getenv('APP_ENV') !== 'testing' || getenv('DB_CONNECTION') !== 'mysql' || getenv('DB_HOST') !== '127.0.0.1' || ! str_starts_with((string) getenv('DB_DATABASE'), 'gc_rbac_')) {
        throw new ConcurrencyFailure('Isolated local gc_rbac_* MariaDB test database required.');
    }
    require dirname(__DIR__, 2).'/vendor/autoload.php';
    $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    function ivSignal(string $s): void
    {
        echo $s."\n";
        flush();
    }
    function ivVerify(bool $ok, string $s): void
    {
        if (! $ok) {
            throw new ConcurrencyFailure($s);
        }
    }
    if (($argv[1] ?? '') === '--worker') {
        [$mode,$id,$actorId] = array_slice($argv, 2);
        $r = Insight::findOrFail((int) $id);
        $token = CmsPublishing::version($r);
        if (str_ends_with($mode, '-held')) {
            DB::transaction(function () use ($mode, $r, $actorId) {
                if ($mode === 'withdraw-held') {
                    $actor = User::findOrFail((int) $actorId);
                    app(CmsPublishing::class)->insight($actor, $actor->auth_version, $r->id, ['status' => 'archived']);
                } else {
                    ivVerify($r->incrementViewCount(), 'First increment failed');
                }
                ivSignal('lock-held');
                ivVerify(ConcurrencyRunner::current()->readLine(STDIN) === 'continue', 'Missing barrier release');
            });
            ivSignal('ok');
        } else {
            $announced = false;
            DB::connection()->beforeExecuting(function ($sql) use (&$announced, $mode) {
                $target = $mode === 'edit' ? str_contains($sql, 'for update') && str_contains($sql, 'insights') : str_starts_with(strtolower($sql), 'update') && str_contains($sql, 'insights');
                if (! $announced && $target) {
                    $announced = true;
                    ivSignal('attempting-row');
                }
            });
            if ($mode === 'edit') {
                $actor = User::findOrFail((int) $actorId);
                app(CmsPublishing::class)->insight($actor, $actor->auth_version, $r->id, ['_content_version' => $token, 'title' => 'Edited after view']);
                ivSignal('edited');
            } else {
                ivSignal($r->incrementViewCount() ? 'counted' : 'ineligible');
            }
        }

        return;
    }
    function ivWorker(string $mode, int $id, int $actor): array
    {
        $p = proc_open([PHP_BINARY, __FILE__, '--worker', $mode, (string) $id, (string) $actor], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, base_path());

        return ConcurrencyRunner::current()->track($p, $pipes);
    }
    function ivExpect(array $w, string $expected): void
    {
        $actual = ConcurrencyRunner::current()->readLine($w[1][1]);
        ivVerify($actual === $expected, "Expected $expected; got $actual");
    }
    ivVerify(DB::getDriverName() === 'mysql' && User::count() === 0, 'Fresh isolated database required; runner never clears accounts');
    $root = User::factory()->create();
    Artisan::call('rbac:super-admin', ['user' => $root->id, '--reviewed' => true]);
    $root->refresh();
    $category = InsightCategory::create(['name' => 'Concurrency fixture']);
    foreach (['atomic', 'withdrawal', 'editor-version'] as $case) {
        $scenario = 'counter.'.$case;
        $runner->begin($scenario);
        $r = Insight::create(['uuid' => Str::uuid(), 'slug' => 'views-'.Str::uuid(), 'category_id' => $category->id, 'title' => 'Original', 'content' => '<p>Original body.</p>', 'status' => 'published', 'published_at' => now()->subDay()])->fresh();
        $modified = $r->updated_at->toAtomString();
        $first = ivWorker($case === 'withdrawal' ? 'withdraw-held' : 'increment-held', $r->id, $root->id);
        ivExpect($first, 'lock-held');
        $second = ivWorker($case === 'editor-version' ? 'edit' : 'increment', $r->id, $root->id);
        ivExpect($second, 'attempting-row');
        fwrite($first[1][0], "continue\n");
        fflush($first[1][0]);
        ivExpect($first, 'ok');
        ivExpect($second, match ($case) {
            'withdrawal' => 'ineligible','editor-version' => 'edited',default => 'counted'
        });
        $runner->finish($first);
        $runner->finish($second);
        $r->refresh();
        ivVerify($r->view_count === match ($case) {
            'atomic' => 2,'editor-version' => 1,default => 0
        }, 'Lost or unauthorized view count');
        if ($case === 'atomic') {
            ivVerify($r->updated_at->toAtomString() === $modified, 'Counter changed editorial lastmod');
        }
        if ($case === 'withdrawal') {
            ivVerify($r->status === 'archived', 'Counter republished withdrawn content');
        }
        if ($case === 'editor-version') {
            ivVerify($r->title === 'Edited after view', 'Counter broke protected edit');
        }
        $runner->pass($scenario, 'Independent connections, held row and observed wait boundary');
    }
    ivSignal('Database: '.DB::selectOne('select version() as version')->version.'; isolation: '.DB::selectOne('select @@tx_isolation as isolation_level')->isolation_level);
});
