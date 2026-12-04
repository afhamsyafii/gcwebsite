<?php

use App\Models\Insight;
use App\Models\InsightCategory;
use App\Services\Analytics\Collector;
use App\Services\Analytics\Reports;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

if (getenv('APP_ENV') !== 'testing' || getenv('DB_CONNECTION') !== 'mysql'
    || ! str_starts_with((string) getenv('DB_DATABASE'), 'gc_phase4e1_')
    || ! str_starts_with((string) getenv('DB_SOCKET'), '/tmp/gc-phase4e1-')
    || ! function_exists('pcntl_fork')) {
    throw new RuntimeException('Fresh isolated MariaDB analytics fixture and PCNTL required.');
}

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

function requireAnalytics(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

function submitAnalyticsTogether(array $tokens, string $browser): void
{
    DB::purge();
    [$reader, $writer] = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_DGRAM, STREAM_IPPROTO_IP);
    $workers = [];
    foreach ($tokens as $token) {
        $pid = pcntl_fork();
        requireAnalytics($pid >= 0, 'Unable to fork the local integration worker.');
        if ($pid === 0) {
            fclose($writer);
            pcntl_alarm(25);
            try {
                requireAnalytics(fread($reader, 1) === 's', 'Missing start barrier.');
                app(Collector::class)->accept($token, $browser);
                exit(0);
            } catch (Throwable $e) {
                fwrite(STDERR, 'Concurrent event failed: '.$e::class.PHP_EOL);
                exit(1);
            }
        }
        $workers[] = $pid;
    }
    fclose($reader);
    foreach ($workers as $pid) {
        requireAnalytics(fwrite($writer, 's') === 1, 'Unable to release the worker.');
    }
    fclose($writer);
    foreach ($workers as $pid) {
        pcntl_waitpid($pid, $status);
        requireAnalytics(pcntl_wifexited($status) && pcntl_wexitstatus($status) === 0, 'An analytics worker did not finish successfully.');
    }
}

requireAnalytics(str_contains(DB::scalar('SELECT VERSION()'), 'MariaDB') && ! Schema::hasTable('visitors'), 'Expected a fresh MariaDB schema.');
requireAnalytics(Artisan::call('migrate', [
    '--path' => 'database/migrations/2025_11_13_031019_create_visitors_table.php', '--force' => true,
]) === 0, 'Legacy fixture schema failed.');
DB::table('visitors')->insert(['ip_address' => '192.0.2.19', 'visited_at' => '2025-11-20 10:00:00']);
requireAnalytics(Artisan::call('migrate', ['--force' => true]) === 0, 'Forward migration failed.');
requireAnalytics(DB::table('visitors')->where('ip_address', '192.0.2.19')->count() === 1, 'Historical visitor was lost.');

$category = InsightCategory::create(['name' => 'Analytics fixture']);
$insight = Insight::create([
    'uuid' => (string) Str::uuid(), 'category_id' => $category->id, 'title' => 'Analytics fixture article',
    'slug' => 'analytics-fixture-article', 'content' => '<p>Example article</p>', 'status' => 'published', 'view_count' => 10,
]);
$path = '/insights/'.$insight->slug;
$request = Request::create('http://localhost'.$path, server: ['HTTP_USER_AGENT' => 'Mozilla/5.0 Chrome/131.0']);
$request->setRouteResolver(fn () => (new Route('GET', $path, fn () => null))->name('insights.show'));
$request->attributes->set(Insight::class, $insight);
$browser = 'v1.'.bin2hex(random_bytes(32));
$collector = app(Collector::class);
$issue = fn () => $collector->issue($request, $browser, $path);
$first = $issue();
submitAnalyticsTogether([$first, $first, $issue(), $issue(), $first, $issue()], $browser);
requireAnalytics(DB::table('analytics_visitors')->count() === 1, 'Simultaneous first events created multiple visitors.');
requireAnalytics(DB::table('analytics_sessions')->count() === 1, 'Simultaneous first events created multiple sessions.');
requireAnalytics(DB::table('analytics_page_views')->count() === 4, 'First event retries counted incorrectly.');
requireAnalytics($insight->fresh()->view_count === 11, 'Concurrent same-session article views incremented popularity incorrectly.');

$stale = now()->utc()->subMinutes(31);
DB::table('analytics_visitors')->update(['last_seen_at' => $stale]);
DB::table('analytics_sessions')->update(['last_activity_at' => $stale]);
$next = $issue();
submitAnalyticsTogether([$next, $first, $next, $issue(), $issue()], $browser);
requireAnalytics(DB::table('analytics_visitors')->count() === 1, 'Returning browser was duplicated.');
requireAnalytics(DB::table('analytics_sessions')->count() === 2, 'Concurrent expiry created extra sessions.');
requireAnalytics(DB::table('analytics_page_views')->count() === 7, 'Concurrent expiry or retries miscounted events.');
requireAnalytics($insight->fresh()->view_count === 12, 'Concurrent expiry did not produce exactly one article popularity increment.');

$session = DB::table('analytics_sessions')->max('id');
$now = now()->toImmutable()->utc();
for ($batch = 0; $batch < 200; $batch++) {
    $rows = [];
    for ($row = 0; $row < 500; $row++) {
        $date = $now->subDays(($batch * 500 + $row) % 90);
        $rows[] = ['session_id' => $session, 'event_id' => bin2hex(random_bytes(16)), 'path' => '/about-us', 'viewed_at' => $date];
    }
    DB::table('analytics_page_views')->insert($rows);
}

$reportTimes = [];
for ($run = 0; $run < 15; $run++) {
    $start = hrtime(true);
    $report = app(Reports::class)->dashboard('30d');
    $reportTimes[] = (hrtime(true) - $start) / 1e6;
    requireAnalytics($report['available'] && $report['total'] === 100007 && count($report['values']) === 30, 'Representative dashboard result was incorrect.');
}
$collectTimes = [];
for ($run = 0; $run < 50; $run++) {
    $token = $issue();
    $start = hrtime(true);
    $collector->accept($token, $browser);
    $collectTimes[] = (hrtime(true) - $start) / 1e6;
}
requireAnalytics(DB::table('analytics_page_views')->count() === 100057, 'Representative collection count was incorrect.');
requireAnalytics($insight->fresh()->view_count === 12, 'Repeated article views inflated the popularity total.');

sort($reportTimes);
sort($collectTimes);
$archiveDate = $now->subDays(91);
$archiveBrowser = DB::table('analytics_visitors')->insertGetId([
    'browser_hash' => hash('sha256', random_bytes(32)), 'first_seen_at' => $archiveDate, 'last_seen_at' => $archiveDate,
]);
$archiveSession = DB::table('analytics_sessions')->insertGetId([
    'visitor_id' => $archiveBrowser, 'started_at' => $archiveDate, 'last_activity_at' => $archiveDate,
    'landing_path' => $path, 'traffic_source' => 'direct', 'device' => 'unknown', 'browser_family' => 'unknown',
]);
DB::table('analytics_page_views')->insert([
    'session_id' => $archiveSession, 'event_id' => bin2hex(random_bytes(16)),
    'path' => $path, 'viewed_at' => $archiveDate, 'insight_id' => $insight->id,
]);
foreach ([[], ['--apply' => true]] as $options) {
    requireAnalytics(Artisan::call('analytics:prune', $options) === 0, 'Retention fixture command failed.');
    $output = Artisan::output();
    foreach (['page views 1', 'orphan sessions 1', 'orphan browsers 1'] as $count) {
        requireAnalytics(str_contains($output, $count."\n"), 'Incorrect retention fixture count.');
    }
    $expected = $options === [] ? 100058 : 100057;
    requireAnalytics(DB::table('analytics_page_views')->count() === $expected, 'Retention fixture changed unexpected views.');
}
requireAnalytics(! DB::table('analytics_sessions')->where('id', $archiveSession)->exists()
    && ! DB::table('analytics_visitors')->where('id', $archiveBrowser)->exists(), 'Retention left an expired parent.');
requireAnalytics(DB::table('visitors')->count() === 1 && $insight->fresh()->view_count === 12, 'Retention changed a historical record.');

echo json_encode([
    'engine' => DB::scalar('SELECT VERSION()'), 'historical_visitor_preserved' => true,
    'concurrent_processes' => [6, 5], 'concurrent_events' => 7, 'visitor_count' => 1, 'session_count' => 2,
    'original_article_views' => 10, 'final_article_views' => 12,
    'retention_preview_and_apply_matched' => true,
    'volume_page_views' => 100057,
    'report_ms' => ['median' => round($reportTimes[7], 2), 'p95' => round($reportTimes[14], 2)],
    'collector_ms' => ['median' => round($collectTimes[24], 2), 'p95' => round($collectTimes[47], 2)],
], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;
