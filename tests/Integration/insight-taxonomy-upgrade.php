<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

function verifyTaxonomyUpgrade(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

$driver = DB::getDriverName();
$database = DB::connection()->getDatabaseName();
verifyTaxonomyUpgrade(app()->environment('testing') && (
    ($driver === 'sqlite' && $database === ':memory:') ||
    ($driver === 'mysql' && config('database.connections.mysql.host') === '127.0.0.1'
        && $database === 'gc_rbac_publishing_ci' && getenv('RBAC_CONCURRENCY_TEST') === '1')
), 'Use only the isolated taxonomy upgrade database.');
verifyTaxonomyUpgrade(! Schema::hasTable('migrations') && ! Schema::hasTable('insights'), 'Use an empty disposable database.');

$latest = 'database/migrations/2026_12_02_000001_protect_insight_taxonomy.php';
$baseline = array_map(fn ($path) => 'database/migrations/'.basename($path), glob(database_path('migrations/*.php')));
$baseline = array_values(array_diff($baseline, [$latest]));
verifyTaxonomyUpgrade(Artisan::call('migrate', ['--path' => $baseline, '--force' => true]) === 0, 'Baseline migrations did not complete.');

$category = DB::table('insight_categories')->insertGetId(['name' => 'Preserved category']);
$categoryDuplicate = DB::table('insight_categories')->insertGetId(['name' => $driver === 'sqlite' ? 'Preserved category' : 'PRESERVED CATEGORY']);
$tag = DB::table('insight_tags')->insertGetId(['name' => 'Preserved tag']);
$tagDuplicate = DB::table('insight_tags')->insertGetId(['name' => 'Preserved tag']);
$articles = [];
foreach (['draft', 'published', 'archived'] as $status) {
    $id = DB::table('insights')->insertGetId([
        'uuid' => (string) Str::uuid(), 'category_id' => $category, 'title' => $status.' title',
        'slug' => 'upgrade-'.$status, 'content' => '<p>Preserved content</p>', 'status' => $status,
        'published_at' => $status === 'published' ? '2026-01-01 00:00:00' : null,
    ]);
    $articles[] = $id;
    DB::table('insight_pivot_tags')->insert(['insight_id' => $id, 'tag_id' => $tag]);
}

$snapshot = fn () => collect(['insight_categories', 'insight_tags', 'insights', 'insight_pivot_tags'])
    ->mapWithKeys(fn ($table) => [$table => DB::table($table)->orderBy('id')->get()->toJson()])->all();
$before = $snapshot();
verifyTaxonomyUpgrade(Artisan::call('insights:taxonomy-preflight') === 1, 'Historical duplicate names were accepted.');
$output = Artisan::output();
verifyTaxonomyUpgrade(str_contains($output, "insight_categories duplicate-name group starting at ID $category")
    && str_contains($output, "insight_tags duplicate-name group starting at ID $tag"), 'Preflight did not give contextual IDs.');
verifyTaxonomyUpgrade(! str_contains($output, 'Preserved category') && ! str_contains($output, 'Preserved tag'), 'Preflight emitted record values.');
$migration = require base_path($latest);
try {
    $migration->up();
    throw new LogicException('Migration accepted unreconciled historical names.');
} catch (RuntimeException $error) {
    verifyTaxonomyUpgrade(str_contains($error->getMessage(), 'migration blocked'), 'Unexpected migration failure.');
}
verifyTaxonomyUpgrade($snapshot() === $before && ! Schema::hasIndex('insight_categories', 'insight_categories_name_unique'), 'Blocked migration changed business records or constraints.');

// Reconcile only synthetic records in this isolated upgrade fixture.
DB::table('insight_categories')->where('id', $categoryDuplicate)->update(['name' => 'Synthetic reconciled category']);
DB::table('insight_tags')->where('id', $tagDuplicate)->update(['name' => 'Synthetic reconciled tag']);
if ($driver === 'sqlite') {
    DB::table('insight_categories')->insert(['name' => 'PRESERVED CATEGORY']);
}
$reconciled = $snapshot();
verifyTaxonomyUpgrade(Artisan::call('insights:taxonomy-preflight') === 0, 'Valid historical data did not pass preflight.');
verifyTaxonomyUpgrade(Artisan::call('migrate', ['--path' => [$latest], '--force' => true]) === 0, 'Forward migration did not complete.');
verifyTaxonomyUpgrade($snapshot() === $reconciled, 'Forward migration changed business records.');
verifyTaxonomyUpgrade(Artisan::call('migrate', ['--force' => true]) === 0 && str_contains(Artisan::output(), 'Nothing to migrate'), 'Applied migration was not stable.');
$migration->up(); // Resume after DDL committed but before the migration ledger was updated.
verifyTaxonomyUpgrade($snapshot() === $reconciled, 'Resumed migration changed business records.');

foreach (['insight_categories' => $category, 'insight_tags' => $tag] as $table => $id) {
    try {
        DB::table($table)->where('id', $id)->delete();
        throw new LogicException('A referenced taxonomy record was deleted.');
    } catch (QueryException $error) {
        verifyTaxonomyUpgrade($snapshot() === $reconciled, 'Rejected direct delete changed relationships.');
    }
}
if ($driver === 'mysql') {
    foreach (['insights' => 'category_id', 'insight_pivot_tags' => 'tag_id'] as $table => $column) {
        $constraints = collect(Schema::getForeignKeys($table))->where('columns', [$column])->values();
        verifyTaxonomyUpgrade($constraints->count() === 1 && strtolower($constraints[0]['on_delete']) === 'restrict', 'Native restrictive foreign key is missing.');
    }
}

try {
    $migration->down();
    throw new LogicException('An unsafe cascade downgrade was allowed.');
} catch (RuntimeException $error) {
    verifyTaxonomyUpgrade(str_contains($error->getMessage(), 'roll-forward'), 'Missing recovery direction.');
}
verifyTaxonomyUpgrade($snapshot() === $reconciled, 'Blocked rollback changed business records.');
DB::table('insights')->where('id', $articles[0])->delete();
verifyTaxonomyUpgrade(DB::table('insight_pivot_tags')->count() === 2 && DB::table('insight_pivot_tags')->where('insight_id', $articles[0])->doesntExist(), 'Normal Insight deletion failed pivot cleanup.');
verifyTaxonomyUpgrade(DB::table('insight_categories')->count() >= 2 && DB::table('insight_tags')->count() === 2, 'Insight deletion affected taxonomy records.');
echo 'Taxonomy upgrade verified on '.$driver.' '.DB::connection()->getPdo()->getAttribute(PDO::ATTR_SERVER_VERSION).PHP_EOL;
