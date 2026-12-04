<?php

use App\Models\Insight;
use App\Models\InsightCategory;
use App\Models\Page;
use App\Models\User;
use App\Models\Visitor;
use App\Services\Analytics\Preference;
use App\Services\Analytics\Reports;
use Carbon\CarbonImmutable;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\AnalyticsFixture;

function analyticsGrant(TestResponse $response): string
{
    $response->assertOk()->assertHeader('Cache-Control', 'no-store, private');
    expect(preg_match('/name="gc-analytics-event" content="([^"]+)"/', $response->getContent(), $match))->toBe(1);

    return $match[1];
}

beforeEach(function () {
    config(['analytics.enabled' => true]);
    $this->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0) Chrome/131.0.0.0 Safari/537.36')
        ->withHeader('Origin', 'http://localhost')->withCredentials();
});

it('uses opt-in secure host-only cookies and preserves browsing after refusal and withdrawal', function () {
    $this->get('/')->assertOk()->assertSee('Allow analytics')->assertDontSee('gc-analytics-event')->assertCookieMissing(Preference::COOKIE);
    $this->assertDatabaseCount('analytics_page_views', 0);

    $accepted = $this->post('/analytics/preferences', ['choice' => 'allow'])->assertStatus(303);
    $cookie = $accepted->getCookie(Preference::COOKIE);
    expect($cookie->getValue())->toMatch('/\Av1\.[a-f0-9]{64}\z/');
    expect($cookie->isSecure())->toBeTrue();
    expect($cookie->isHttpOnly())->toBeTrue();
    expect($cookie->getDomain())->toBeNull();
    expect($cookie->getPath())->toBe('/');
    expect($cookie->getSameSite())->toBe('lax');

    $this->withCookie(Preference::COOKIE, $cookie->getValue());
    $response = $this->get('/about-us')->assertSee('Withdraw analytics consent');
    expect($response->getContent())->toMatch('/value="allow"\s+hidden disabled/');
    $grant = analyticsGrant($response);
    $this->postJson('/analytics/page-view', ['event' => $grant])->assertNoContent()->assertCookieMissing(config('session.cookie'));
    $this->assertDatabaseCount('analytics_page_views', 1);

    $declined = $this->post('/analytics/preferences', ['choice' => 'decline', 'return' => '//external.test/']);
    $declined->assertStatus(303)->assertRedirect('/#analytics-preferences')->assertCookie(Preference::COOKIE, 'v1.declined');
    $this->withCookie(Preference::COOKIE, 'v1.declined')->get('/about-us')->assertOk()->assertDontSee('gc-analytics-event');
    $this->postJson('/analytics/page-view', ['event' => $grant])->assertNoContent();
    $this->assertDatabaseCount('analytics_page_views', 1);
});

it('confirms enhanced preferences and blocks grants after withdrawal', function () {
    $accepted = $this->postJson('/analytics/preferences', ['choice' => 'allow'])->assertNoContent();
    $cookie = $accepted->getCookie(Preference::COOKIE)->getValue();
    $grant = analyticsGrant($this->withCookie(Preference::COOKIE, $cookie)->get('/'));
    $withdraw = $this->postJson('/analytics/preferences', ['choice' => 'decline'])->assertNoContent();
    $withdraw->assertCookie(Preference::COOKIE, 'v1.declined');
    $this->withCookie(Preference::COOKIE, 'v1.declined')
        ->postJson('/analytics/page-view', ['event' => $grant])->assertNoContent();
    $this->assertDatabaseCount('analytics_page_views', 0);

    config(['analytics.enabled' => false]);
    $this->postJson('/analytics/preferences', ['choice' => 'allow'])->assertStatus(409)->assertCookieMissing(Preference::COOKIE);
});

it('adds one article popularity count per consented session and preserves historical and editorial values', function () {
    $category = InsightCategory::create(['name' => 'Analytics fixture']);
    $insight = Insight::create([
        'uuid' => (string) Str::uuid(), 'category_id' => $category->id, 'title' => 'Analytics fixture article',
        'slug' => 'analytics-fixture-article', 'content' => '<p>Example article</p>', 'status' => 'published', 'view_count' => 12,
    ]);
    $path = '/insights/'.$insight->slug;
    $this->get($path)->assertOk()->assertDontSee('gc-analytics-event');
    $this->withCookie(Preference::COOKIE, 'v1.declined')->get($path)->assertOk()->assertDontSee('gc-analytics-event');
    expect($insight->fresh()->view_count)->toBe(12);
    $this->assertDatabaseCount('analytics_page_views', 0);

    $browser = 'v1.'.str_repeat('c', 64);
    $grant = analyticsGrant($this->withCookie(Preference::COOKIE, $browser)->get($path));
    expect($insight->fresh()->view_count)->toBe(12);
    $this->postJson('/analytics/page-view', ['event' => $grant])->assertNoContent();
    $this->postJson('/analytics/page-view', ['event' => $grant])->assertNoContent();
    expect($insight->fresh()->view_count)->toBe(13)
        ->and($insight->fresh()->updated_at->equalTo($insight->updated_at))->toBeTrue();
    $this->assertDatabaseCount('analytics_page_views', 1);

    $insight->update(['slug' => 'analytics-fixture-renamed']);
    $path = '/insights/'.$insight->slug;
    $repeat = analyticsGrant($this->get($path));
    $this->postJson('/analytics/page-view', ['event' => $repeat])->assertNoContent();
    expect($insight->fresh()->view_count)->toBe(13);
    $this->assertDatabaseCount('analytics_page_views', 2);

    $this->travel(30)->minutes();
    $next = analyticsGrant($this->get($path));
    $this->postJson('/analytics/page-view', ['event' => $next])->assertNoContent();
    expect($insight->fresh()->view_count)->toBe(14);
    $this->assertDatabaseCount('analytics_sessions', 2);

    $this->travel(30)->minutes();
    $pending = analyticsGrant($this->get($path));
    $insight->update(['status' => 'draft']);
    $this->postJson('/analytics/page-view', ['event' => $pending])->assertNoContent();
    expect($insight->fresh()->view_count)->toBe(14);
    $this->assertDatabaseHas('analytics_page_views', ['path' => $path, 'insight_id' => null]);
});

it('counts returning browsers and genuine repeat navigations but deduplicates retries and expires inactive sessions', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-01 12:00:00', 'Asia/Kuala_Lumpur'));
    $browser = 'v1.'.str_repeat('a', 64);
    $this->withCookie(Preference::COOKIE, $browser)->withHeader('Referer', 'https://www.google.com.my/search?q=private-value');
    $initial = analyticsGrant($this->get('/software-solutions?unused=private@example.test'));
    $this->postJson('/analytics/page-view', ['event' => $initial])->assertNoContent();
    $this->postJson('/analytics/page-view', ['event' => $initial])->assertNoContent();
    $this->assertDatabaseCount('analytics_page_views', 1);

    $this->travel(29)->minutes();
    $second = analyticsGrant($this->get('/software-solutions'));
    expect($second)->not->toBe($initial);
    $this->postJson('/analytics/page-view', ['event' => $second])->assertNoContent();
    $this->assertDatabaseCount('analytics_sessions', 1);

    $this->travel(30)->minutes();
    $third = analyticsGrant($this->get('/services'));
    $this->postJson('/analytics/page-view', ['event' => $third])->assertNoContent();
    $this->assertDatabaseCount('analytics_visitors', 1);
    $this->assertDatabaseCount('analytics_sessions', 2);
    $this->assertDatabaseCount('analytics_page_views', 3);
    $this->assertDatabaseHas('analytics_visitors', ['browser_hash' => hash('sha256', $browser), 'first_seen_at' => '2026-12-01 04:00:00']);
    $this->assertDatabaseHas('analytics_sessions', [
        'landing_path' => '/software-solutions', 'traffic_source' => 'organic', 'referring_domain' => 'google.com.my',
        'device' => 'desktop', 'browser_family' => 'chrome', 'started_at' => '2026-12-01 04:00:00',
    ]);
    $this->assertDatabaseHas('analytics_page_views', ['path' => '/software-solutions', 'route_name' => 'software.index', 'viewed_at' => '2026-12-01 04:00:00']);
});

it('issues no analytics credentials or events with tracking disabled', function () {
    config(['analytics.enabled' => false]);
    $this->get('/')->assertOk()->assertDontSee('Analytics preferences')->assertDontSee('gc-analytics-event');
    $this->post('/analytics/preferences', ['choice' => 'allow'])->assertStatus(303)->assertCookieMissing(Preference::COOKIE);
    $this->withCookie(Preference::COOKIE, 'v1.'.str_repeat('b', 64))->get('/')
        ->assertOk()->assertSee('Withdraw analytics consent')->assertDontSee('gc-analytics-event');
    $this->postJson('/analytics/page-view', ['event' => 'invalid'])->assertNoContent();
    $this->assertDatabaseCount('analytics_visitors', 0);
});

it('excludes crawlers, prefetch, iframes, staff, private paths, failure pages and non-page responses', function () {
    $this->withCookie(Preference::COOKIE, 'v1.'.str_repeat('c', 64));
    foreach (['/login', '/admin/dashboard', '/account/security', '/staff/invitations/unavailable',
        '/reset-password/synthetic-token', '/knowledge-center/search?q=private', '/page-assets/1/index.html',
        '/storage/applications/private.pdf', '/sitemap.xml', '/robots.txt', '/up', '/services/missing'] as $path) {
        $this->get($path)->assertDontSee('gc-analytics-event');
    }
    $this->get('/about-us', ['User-Agent' => 'Googlebot/2.1'])->assertOk()->assertDontSee('gc-analytics-event');
    $this->get('/about-us', ['Sec-Purpose' => 'prefetch;prerender'])->assertOk()->assertDontSee('gc-analytics-event');
    $this->get('/about-us', ['Sec-Fetch-Dest' => 'iframe'])->assertOk()->assertDontSee('gc-analytics-event');
    $this->head('/about-us')->assertOk()->assertDontSee('gc-analytics-event');
    $this->withSession(['contact_enquiry_accepted' => true])->get('/contact-us')->assertOk()->assertDontSee('gc-analytics-event');

    Route::middleware('web')->get('/analytics-json-probe', fn () => response()->json(['ready' => true]))->name('faqs.index');
    Route::middleware('web')->get('/analytics-redirect-probe', fn () => redirect('/'))->name('custom.page.single');
    Route::middleware('web')->get('/analytics-error-probe', fn () => response()->view('frontend.contact-confirmation', status: 503))->name('contact.index');
    $this->get('/analytics-json-probe')->assertOk()->assertDontSee('gc-analytics-event');
    $this->get('/analytics-redirect-probe')->assertRedirect('/')->assertDontSee('gc-analytics-event');
    $this->get('/analytics-error-probe')->assertStatus(503)->assertDontSee('name="gc-analytics-event"', false);

    $user = User::factory()->create(['is_active' => true, 'auth_version' => str_repeat('d', 64)]);
    $this->actingAs($user)->withSession(['auth_version' => $user->auth_version])->get('/about-us')
        ->assertOk()->assertDontSee('gc-analytics-event');
    $this->assertDatabaseCount('analytics_page_views', 0);
});

it('ignores tampered, expired, cross-origin and other browsers’ grants', function () {
    $browser = 'v1.'.str_repeat('d', 64);
    $this->withCookie(Preference::COOKIE, 'forged-browser')->get('/')->assertOk()->assertDontSee('gc-analytics-event');
    $grant = analyticsGrant($this->withCookie(Preference::COOKIE, $browser)->get('/'));

    $this->postJson('/analytics/page-view', ['event' => 'tampered'.$grant])->assertNoContent();
    $this->postJson('/analytics/page-view', ['event' => $grant, 'extra' => str_repeat('x', 2304)])->assertNoContent();
    $this->postJson('/analytics/page-view', ['event' => $grant], ['Origin' => 'https://external.test'])->assertNoContent();
    $this->postJson('/analytics/page-view', ['event' => $grant], ['Sec-Fetch-Site' => 'cross-site'])->assertNoContent();
    $this->withCookie(Preference::COOKIE, 'v1.'.str_repeat('1', 64))->postJson('/analytics/page-view', ['event' => $grant])->assertNoContent();
    $this->travel(5)->minutes();
    $this->withCookie(Preference::COOKIE, $browser)->postJson('/analytics/page-view', ['event' => $grant])->assertNoContent();
    $this->assertDatabaseCount('analytics_page_views', 0);
});

it('limits excessive delivery attempts without changing the accepted view or its session', function () {
    $this->withCookie(Preference::COOKIE, 'v1.'.str_repeat('6', 64));
    $grant = analyticsGrant($this->get('/'));
    for ($attempt = 0; $attempt < 120; $attempt++) {
        $this->postJson('/analytics/page-view', ['event' => $grant])->assertNoContent();
    }
    $this->postJson('/analytics/page-view', ['event' => $grant])->assertStatus(429);
    $this->assertDatabaseCount('analytics_page_views', 1);
    $this->assertDatabaseCount('analytics_sessions', 1);
    $this->get('/')->assertOk();
});

it('measures the published HTML shell once and omits iframe files and draft content', function () {
    Storage::fake('local');
    $version = (string) Str::uuid();
    Storage::disk('local')->put('custom-pages/'.$version.'/index.html', '<!doctype html><p>Published document</p>');
    $page = Page::create(['page_name' => 'Public document', 'slug' => 'public-document', 'page_type' => 'html',
        'file_path' => 'custom-pages/'.$version, 'is_active' => true]);
    Page::create(['page_name' => 'Draft document', 'slug' => 'draft-document', 'page_type' => 'html', 'is_active' => false]);
    $this->withCookie(Preference::COOKIE, 'v1.'.str_repeat('7', 64));
    $grant = analyticsGrant($this->get('/pages/public-document')->assertSee('sandbox="allow-scripts"', false));
    $this->get('/page-assets/'.$page->id.'/v/'.$version.'/index.html', ['Sec-Fetch-Dest' => 'iframe'])
        ->assertOk()->assertSee('Published document')->assertDontSee('gc-analytics-event');
    $this->get('/pages/draft-document')->assertNotFound()->assertDontSee('gc-analytics-event');
    $this->postJson('/analytics/page-view', ['event' => $grant])->assertNoContent();
    $this->assertDatabaseCount('analytics_page_views', 1);
    $this->assertDatabaseHas('analytics_page_views', ['path' => '/pages/public-document']);
});

it('bounds attribution and stores only reviewed classifications and referring domains', function () {
    config(['analytics.campaigns' => 'approved_news', 'analytics.referring_domains' => 'partner.test']);
    $this->withCookie(Preference::COOKIE, 'v1.'.str_repeat('e', 64));
    $grant = analyticsGrant($this->get('/about-us?utm_campaign=approved_news&utm_source=do-not-store', [
        'Referer' => 'https://private-customer.partner.test/private?email=secret@example.test',
        'User-Agent' => 'Mozilla/5.0 (iPad) Safari/604.1',
    ]));
    $this->postJson('/analytics/page-view', ['event' => $grant])->assertNoContent();
    $this->assertDatabaseHas('analytics_sessions', ['traffic_source' => 'campaign', 'referring_domain' => 'partner.test', 'device' => 'tablet', 'browser_family' => 'safari']);
    $this->withCookie(Preference::COOKIE, 'v1.'.str_repeat('f', 64));
    $grant = analyticsGrant($this->get('/about-us?utm_campaign%5B0%5D=approved_news', [
        'Referer' => 'https://facebook.com.unreviewed.test/'.str_repeat('a', 2200),
    ]));
    $this->postJson('/analytics/page-view', ['event' => $grant])->assertNoContent();
    $this->assertDatabaseHas('analytics_sessions', ['traffic_source' => 'direct', 'referring_domain' => null]);
});

it('keeps public HTML available when the analytics store fails', function () {
    $this->withCookie(Preference::COOKIE, 'v1.'.str_repeat('8', 64));
    $grant = analyticsGrant($this->get('/about-us'));
    Schema::drop('analytics_page_views');
    $this->postJson('/analytics/page-view', ['event' => $grant])->assertStatus(503)->assertContent('');
    $this->get('/about-us')->assertOk()->assertSee('Analytics preferences');
    $this->assertDatabaseCount('analytics_visitors', 0);
});

it('reports UTC-stored page views on Kuala Lumpur month and year boundaries without mixing legacy data', function () {
    $this->travelTo(CarbonImmutable::parse('2027-01-01 00:05:00', 'Asia/Kuala_Lumpur'));
    Visitor::create(['ip_address' => '192.0.2.10', 'visited_at' => now()]);
    AnalyticsFixture::views(['2026-01-01 03:00:00', '2026-12-31 15:59:59', '2026-12-31 16:00:00']);
    expect(app(Reports::class)->dashboard('year'))->toMatchArray([
        'timezone' => 'Asia/Kuala_Lumpur', 'available' => true, 'today' => 1, 'month' => 1, 'year' => 1,
        'total' => 3, 'labels' => ['Jan 2027'], 'values' => [1],
    ]);
    $this->travelTo(CarbonImmutable::parse('2027-02-01 00:05:00', 'Asia/Kuala_Lumpur'));
    AnalyticsFixture::views(['2027-01-31 15:59:59', '2027-01-31 16:00:00']);
    expect(app(Reports::class)->dashboard('month'))->toMatchArray([
        'today' => 1, 'month' => 1, 'year' => 3, 'total' => 5, 'labels' => ['1 Feb'], 'values' => [1],
    ]);
});

it('reports a zero state and a bounded aggregate query count without schema or row detail in the dashboard', function () {
    $queries = [];
    DB::listen(function (QueryExecuted $query) use (&$queries) {
        $queries[] = $query->sql;
    });
    expect(app(Reports::class)->dashboard('30d'))->toMatchArray(['available' => true, 'total' => 0, 'values' => array_fill(0, 30, 0)]);
    expect($queries)->toHaveCount(3);
    Schema::drop('analytics_page_views');
    expect(app(Reports::class)->dashboard('30d')['available'])->toBeFalse();
    $this->artisan('analytics:health')->expectsOutput('Analytics schema incomplete. Apply the reviewed additive migration.')->assertFailed();
});

it('previews retention without writes and prunes only stale analytics data when applied', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-03 12:00:00', 'UTC'));
    Visitor::create(['ip_address' => '192.0.2.33', 'visited_at' => now()->subYear()]);
    AnalyticsFixture::views([now()->subDays(120)]);
    DB::table('analytics_visitors')->update(['last_seen_at' => now()->subDays(120)]);
    DB::table('analytics_sessions')->update(['last_activity_at' => now()->subDays(120)]);
    AnalyticsFixture::views([now()->subDays(91), now()->subDays(90)]);
    $retainedSession = DB::table('analytics_sessions')->max('id');
    DB::table('analytics_sessions')->where('id', $retainedSession)->update(['last_activity_at' => now()->subDays(91)]);
    DB::table('analytics_visitors')->where('id', DB::table('analytics_visitors')->max('id'))->update(['last_seen_at' => now()->subDays(91)]);
    AnalyticsFixture::views([now()->utc()]);
    $this->artisan('analytics:health')->expectsOutput('Anonymous browsers 3')->expectsOutput('Sessions 3')
        ->expectsOutput('Page views 4')->expectsOutput('Latest recorded activity UTC 2026-12-03 12:00:00')->assertSuccessful();
    $this->artisan('analytics:prune')->expectsOutput('page views 2')->expectsOutput('orphan sessions 1')->expectsOutput('orphan browsers 1')->assertSuccessful();
    $this->assertDatabaseCount('analytics_page_views', 4);
    $this->assertDatabaseCount('analytics_sessions', 3);
    $this->assertDatabaseCount('analytics_visitors', 3);
    $this->artisan('analytics:prune --apply')->expectsOutput('page views 2')->expectsOutput('orphan sessions 1')->expectsOutput('orphan browsers 1')->assertSuccessful();
    $this->assertDatabaseCount('analytics_visitors', 2);
    $this->assertDatabaseCount('analytics_sessions', 2);
    $this->assertDatabaseCount('analytics_page_views', 2);
    $this->assertDatabaseHas('analytics_page_views', ['session_id' => $retainedSession, 'viewed_at' => now()->subDays(90)->toDateTimeString()]);
    expect(DB::select('PRAGMA foreign_key_check'))->toBe([]);
    $this->assertDatabaseCount('visitors', 1);
});
