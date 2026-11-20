<?php

use App\Models\CompanyDetails;
use App\Models\Insight;
use App\Models\InsightCategory;
use App\Models\InsightTag;
use App\Models\SeoEntry;
use App\Models\User;
use App\Services\CmsPublishing;
use App\Services\Insights\Presentation;
use App\Services\Seo\ContentCatalog;
use App\Services\Seo\SeoAdministration;
use App\Services\Seo\SeoManager;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

function insightsPublicRoot(): User
{
    CompanyDetails::firstOrCreate(['company_name' => 'Insights synthetic fixture'], ['brand_name' => 'Gold-Cheers']);
    $u = User::factory()->create();
    Artisan::call('rbac:super-admin', ['user' => $u->id, '--reviewed' => true]);

    return $u->fresh();
}
function insightsPublicRecord(array $overrides = []): Insight
{
    $c = InsightCategory::firstOrCreate(['name' => 'Company News']);

    return Insight::create(array_replace(['uuid' => (string) Str::uuid(), 'category_id' => $c->id, 'title' => 'Gold-Cheers Update', 'slug' => 'update-'.Str::uuid(), 'content' => '<p>Useful company information.</p>', 'author' => 'Gold-Cheers Team', 'status' => 'published', 'published_at' => now()->subDay()], $overrides));
}
beforeEach(function () {
    CompanyDetails::firstOrCreate(['company_name' => 'Insights synthetic fixture'], ['brand_name' => 'Gold-Cheers']);
    Http::preventStrayRequests();
});

it('lists and renders eligible existing Insights with author categories and tags', function () {
    $r = insightsPublicRecord(['slug' => 'existing_company-update']);
    $tag = InsightTag::create(['name' => 'Digital Business']);
    $r->tags()->attach($tag);
    $this->get('/insights')->assertOk()->assertSee('Insights &amp; Company News', false)->assertSee('Latest insight')->assertSee('Gold-Cheers Team')->assertSee('Digital Business')->assertSee('/insights/existing_company-update', false);
    $this->get('/insights/'.$r->slug)->assertOk()->assertSee('Useful company information.')->assertSee('Company News')->assertSee('Digital Business')->assertSee('Back to Insights');
});

it('excludes nonpublic Insight states from details listing search related and discovery', function (string $status, ?string $time) {
    $r = insightsPublicRecord(['title' => 'Hidden record sentinel', 'status' => $status, 'published_at' => $time ? now()->addHour() : null]);
    $this->get('/insights')->assertOk()->assertDontSee('Hidden record sentinel');
    $this->get('/insights?q=Hidden')->assertOk()->assertDontSee('Hidden record sentinel');
    $this->get('/insights/'.$r->slug)->assertNotFound();
    expect(app(ContentCatalog::class)->find('insight:'.$r->id))->toBeNull();
    $this->get('/sitemap.xml')->assertOk()->assertDontSee('/insights/'.$r->slug);
    expect($r->fresh()->view_count)->toBe(0);
})->with([['draft', null], ['archived', null], ['published', 'future']]);

it('supports historical published records with no publication date without inventing scheduling', function () {
    $r = insightsPublicRecord(['published_at' => null]);
    $this->get('/insights/'.$r->slug)->assertOk()->assertSee($r->created_at->format('j M Y'));
    expect($r->fresh()->published_at)->toBeNull();
});

it('rejects missing deleted and unsafe legacy slugs gracefully', function () {
    $this->get('/insights/does-not-exist')->assertNotFound();
    $r = insightsPublicRecord();
    $slug = $r->slug;
    $r->delete();
    $this->get('/insights/'.$slug)->assertNotFound();
    foreach (['../private', 'unsafe?path', 'bad slug', 'percent%2fpath', 'back\\slash', "line\nbreak"] as $slug) {
        insightsPublicRecord(['slug' => $slug, 'title' => 'Unsafe URL sentinel']);
    }
    $this->get('/insights')->assertOk()->assertDontSee('Unsafe URL sentinel');
});

it('filters published articles by category and literal keyword with validated query parameters', function () {
    $r = insightsPublicRecord(['title' => 'Efficiency 100%_ guide']);
    $other = InsightCategory::create(['name' => 'Technology']);
    insightsPublicRecord(['title' => 'Other category', 'category_id' => $other->id]);
    $this->get('/insights?category='.$r->category_id)->assertOk()->assertSee('Efficiency 100%_ guide')->assertDontSee('Other category');
    $this->get('/insights?q=0')->assertOk()->assertSee('Efficiency 100%_ guide')->assertDontSee('Other category');
    $this->get('/insights?q='.urlencode('%_'))->assertOk()->assertSee('Efficiency 100%_ guide')->assertDontSee('Other category');
    $this->get('/insights?q='.urlencode("%' OR 1=1 --"))->assertOk()->assertSee('No matching insights')->assertDontSee('Other category');
    foreach (['q[]=bad', 'category[]=1', 'category=-1', 'page=zero'] as $query) {
        $this->getJson('/insights?'.$query)->assertUnprocessable();
    }
});

it('paginates with stable ordering query preservation and eager loaded card relationships', function () {
    for ($i = 0; $i < 25; $i++) {
        insightsPublicRecord(['title' => 'News '.str_pad((string) $i, 2, '0', STR_PAD_LEFT), 'published_at' => now()->subDays($i)]);
    }
    DB::enableQueryLog();
    $this->get('/insights?q=News&page=2')->assertOk()->assertSee('News 12')->assertDontSee('News 00')->assertSee('q=News', false);
    $queries = DB::getQueryLog();
    DB::disableQueryLog();
    // Category/tag eager loading stays bounded rather than one query per card.
    $relations = array_filter($queries, fn ($q) => str_contains($q['query'], 'insight_pivot_tags'));
    expect(count($relations))->toBe(1);
});

it('renders a friendly empty state without manufacturing sample or featured records', function () {
    $this->get('/insights')->assertOk()->assertSee('Updates are on the way')->assertDontSee('Latest insight');
    expect(Insight::count())->toBe(0);
});

it('renders verified current and legacy corporate image paths and rejects unsafe missing or linked files', function () {
    $filename = 'phase3f-'.Str::uuid().'.png';
    $dir = storage_path('app/public/insights');
    if (! is_dir($dir)) {
        mkdir($dir, 0775, true);
    }$file = $dir.'/'.$filename;
    file_put_contents($file, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aS1sAAAAASUVORK5CYII='));
    try {
        $r = insightsPublicRecord(['featured_image' => 'insights/'.$filename]);
        $p = app(Presentation::class);
        expect($p->image($r)['width'])->toBe(1);
        $this->get('/insights/'.$r->slug)->assertOk()->assertSee('src="/storage/insights/'.$filename.'"', false)->assertSee('property="og:image" content="https://goldcheers.com.my/storage/insights/'.$filename.'"', false);
        foreach (['/storage/insights/'.$filename, SeoManager::ORIGIN.'/storage/insights/'.$filename] as $path) {
            $r->featured_image = $path;
            expect($p->image($r))->not->toBeNull();
        }
        foreach (['../.env', 'insights/../../private.png', 'https://external.test/photo.png', 'javascript:alert(1)', 'data:image/png;base64,abc', 'insights/missing.png', 'insights/%2e%2e/photo.png'] as $path) {
            $r->featured_image = $path;
            expect($p->image($r))->toBeNull();
        }
        $link = $dir.'/phase3f-link-'.Str::uuid().'.png';
        symlink($file, $link);
        $r->featured_image = 'insights/'.basename($link);
        expect($p->image($r))->toBeNull();
        unlink($link);
        $r->featured_image = 'insights/missing.png';
        $r->save();
        $this->get('/insights/'.$r->slug)->assertOk()->assertSee('Gold-Cheers Insights illustration');
    } finally {
        if (file_exists($file)) {
            unlink($file);
        }
    }
});

it('sanitizes legacy article HTML and escapes author category and tag markup without evaluating Blade', function () {
    $r = insightsPublicRecord(['author' => '<script>author()</script>']);
    DB::table('insights')->where('id', $r->id)->update(['content' => '<h2>Safe heading</h2><script>unsafe()</script><img src="x" onerror="unsafe()"><a href="javascript:unsafe()">Link</a><p>{{ config("app.key") }}</p><table><tr><td>Safe table</td></tr></table>']);
    $html = $this->get('/insights/'.$r->slug)->assertOk()->assertSee('Safe heading')->assertSee('Safe table')->assertSee('{{ config', false)->getContent();
    expect($html)->not->toContain('<script>unsafe()', 'onerror=', 'javascript:unsafe', '<script>author()');
});

it('shows related published articles from the current category only', function () {
    $r = insightsPublicRecord();
    $good = insightsPublicRecord(['title' => 'Related eligible']);
    insightsPublicRecord(['title' => 'Related draft', 'status' => 'draft']);
    $other = InsightCategory::create(['name' => 'Other']);
    insightsPublicRecord(['title' => 'Unrelated category', 'category_id' => $other->id]);
    $this->get('/insights/'.$r->slug)->assertOk()->assertSee('Related eligible')->assertDontSee('Related draft')->assertDontSee('Unrelated category');
});

it('counts successful public GET detail views once per session window without changing editorial revisions', function () {
    $r = insightsPublicRecord();
    $r->refresh();
    $version = CmsPublishing::version($r);
    $updated = $r->updated_at->toAtomString();
    $this->get('/insights')->assertOk();
    $this->head('/insights/'.$r->slug)->assertOk();
    expect($r->fresh()->view_count)->toBe(0);
    $this->get('/insights/'.$r->slug)->assertOk();
    $this->get('/insights/'.$r->slug)->assertOk();
    expect($r->fresh()->view_count)->toBe(1);
    expect($r->fresh()->updated_at->toAtomString())->toBe($updated);
    expect(CmsPublishing::version($r->fresh()))->toBe($version);
    $this->travel(31)->minutes();
    $this->get('/insights/'.$r->slug)->assertOk();
    expect($r->fresh()->view_count)->toBe(2);
});

it('does not count admin readers or the retained CMS JSON endpoint as public views', function () {
    $root = insightsPublicRoot();
    $r = insightsPublicRecord();
    $this->actingAs($root)->get('/admin/insights/'.$r->id.'/read')->assertOk()->assertSee('View public article');
    $this->get('/admin/insights/'.$r->slug)->assertOk()->assertJsonPath('title', $r->title);
    expect($r->fresh()->view_count)->toBe(0);
});

it('rechecks current eligibility during counter increments and uses SQL atomic arithmetic', function () {
    $r = insightsPublicRecord();
    $snapshot = $r->replicate();
    $snapshot->id = $r->id;
    expect($r->incrementViewCount())->toBeTrue();
    expect($snapshot->incrementViewCount())->toBeTrue();
    expect($r->fresh()->view_count)->toBe(2);
    $r->update(['status' => 'archived']);
    expect($snapshot->incrementViewCount())->toBeFalse();
    expect($r->fresh()->view_count)->toBe(2);
});

it('preserves legacy metadata beneath current SEO overrides and emits article schema without changing other modules', function () {
    $root = insightsPublicRoot();
    $r = insightsPublicRecord(['meta_title' => 'Existing article SEO title', 'meta_description' => 'Existing description.']);
    $this->get('/insights/'.$r->slug)->assertOk()->assertSee('<title>Existing article SEO title</title>', false)->assertSee('BlogPosting', false)->assertSee('Existing description.')->assertSee('property="og:type" content="article"', false)->assertSee('twitter:card', false);
    $ref = 'insight:'.$r->id;
    $this->actingAs($root)->get('/admin/seo/pages/'.$ref)->assertOk();
    $this->put('/admin/seo/pages/'.$ref, ['title' => 'Override article title', 'description' => 'Override description.', 'indexable' => 1, 'follow' => 1, 'sitemap' => 1, 'schema_type' => 'Article', '_version' => SeoAdministration::version(null)])->assertSessionHasNoErrors()->assertRedirect();
    $this->get('/insights/'.$r->slug)->assertOk()->assertSee('<title>Override article title</title>', false)->assertSee('Override description.')->assertSee('"name":"Insights","item":"https://goldcheers.com.my/insights"', false);
    expect($r->fresh()->meta_title)->toBe('Existing article SEO title');
    $this->get('/insights?q=company')->assertOk()->assertSee('noindex,follow')->assertSee('href="https://goldcheers.com.my/insights"', false);
    $this->get('/insights?category='.$r->category_id)->assertOk()->assertSee('noindex,follow');
});

it('includes eligible Insights in catalog and sitemap while overrides cannot publish private content', function () {
    $r = insightsPublicRecord();
    $this->get('/robots.txt')->assertOk()->assertDontSee('Disallow: /insights')->assertDontSee('Disallow: /careers')->assertSee('Disallow: /admin');
    $draft = insightsPublicRecord(['status' => 'draft']);
    SeoEntry::create(['reference' => 'insight:'.$draft->id, 'values' => ['indexable' => true, 'sitemap' => true]]);
    $this->get('/sitemap.xml')->assertOk()->assertSee('<loc>https://goldcheers.com.my/insights</loc>', false)->assertSee('/insights/'.$r->slug)->assertDontSee('/insights/'.$draft->slug);
    expect(app(ContentCatalog::class)->find('insight:'.$draft->id))->toBeNull();
    $this->get('/insights/'.$draft->slug)->assertNotFound();
    $r->update(['status' => 'archived']);
    $this->get('/sitemap.xml')->assertOk()->assertDontSee('/insights/'.$r->slug);
});

it('preserves current admin publication tags URLs stale checks and ordinary user denial', function () {
    Storage::fake('public');
    $root = insightsPublicRoot();
    $c = InsightCategory::create(['name' => 'Admin news']);
    $tag = InsightTag::create(['name' => 'Admin tag']);
    $this->actingAs($root)->post('/admin/insights', ['title' => 'Created from CMS', 'category_id' => $c->id, 'content' => '<p>Admin body.</p>', 'status' => 'published', 'tags' => [$tag->id], 'meta_title' => 'Preserved CMS title'])->assertSessionHasNoErrors()->assertRedirect();
    $r = Insight::where('slug', 'created-from-cms')->firstOrFail();
    $token = CmsPublishing::version($r);
    $this->get('/insights/'.$r->slug)->assertOk()->assertSee('Admin tag');
    $this->patch('/admin/insights/'.$r->id, ['title' => 'Edited from CMS', '_content_version' => $token])->assertRedirect();
    expect($r->fresh()->slug)->toBe('created-from-cms');
    $this->patch('/admin/insights/'.$r->id, ['title' => 'Stale', '_content_version' => $token])->assertConflict();
    $this->actingAs(User::factory()->create())->patch('/admin/insights/'.$r->id, ['status' => 'draft'])->assertForbidden();
    $this->actingAs($root)->patch('/admin/insights/'.$r->id, ['status' => 'archived'])->assertRedirect();
    $this->get('/insights/'.$r->slug)->assertNotFound();
});
