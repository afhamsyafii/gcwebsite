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
    $this->get('/insights')->assertOk()->assertSee('Insights &amp; Company News', false)->assertSee('Latest stories')->assertSee('Gold-Cheers Team')->assertDontSee('Digital Business')->assertSee('/insights/existing_company-update', false);
    $this->get('/insights/'.$r->slug)->assertOk()->assertSee('Useful company information.')->assertSee('Company News')->assertSee('Digital Business')->assertSee('/insights?tag='.$tag->id, false)->assertSee('Back to Insights');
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
    // Listing cards do not load tag pivots unless a tag filter is active.
    $relations = array_filter($queries, fn ($q) => str_contains($q['query'], 'insight_pivot_tags'));
    expect(count($relations))->toBe(0);
});

it('renders a friendly empty state without manufacturing sample or featured records', function () {
    $this->get('/insights')->assertOk()->assertSee('Updates are on the way')->assertDontSee('Latest stories');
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
        $this->get('/insights/'.$r->slug)->assertOk()->assertSee($r->title)->assertDontSee('class="insight-featured"', false)->assertDontSee('Gold-Cheers Insights illustration');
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

it('renders article details for guests without mutating historical popularity or editorial revisions', function () {
    $r = insightsPublicRecord(['view_count' => 10]);
    $r->refresh();
    $version = CmsPublishing::version($r);
    $updated = $r->updated_at->toAtomString();
    $this->get('/insights')->assertOk();
    $this->head('/insights/'.$r->slug)->assertOk();
    expect($r->fresh()->view_count)->toBe(10);
    $this->get('/insights/'.$r->slug)->assertOk();
    $this->get('/insights/'.$r->slug)->assertOk();
    expect($r->fresh()->view_count)->toBe(10);
    expect($r->fresh()->updated_at->toAtomString())->toBe($updated);
    expect(CmsPublishing::version($r->fresh()))->toBe($version);
    $this->travel(31)->minutes();
    $this->get('/insights/'.$r->slug)->assertOk();
    expect($r->fresh()->view_count)->toBe(10);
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

it('uses each of the twelve page records once and uses the id to break publication date ties', function () {
    $newRecords = collect();
    $publishedAt = now()->subDay();
    for ($i = 0; $i < 14; $i++) {
        $newRecords->push(insightsPublicRecord(['title' => 'Edition '.$i, 'published_at' => $publishedAt]));
    }
    $expected = $newRecords->reverse()->pluck('id')->values();
    $first = $this->get('/insights')->assertOk();
    $second = $this->get('/insights?page=2')->assertOk();
    expect($first->viewData('stories')->pluck('id')->values()->all())->toBe($expected->take(4)->all());
    expect($first->viewData('catalogue')->pluck('id')->values()->all())->toBe($expected->slice(4, 8)->values()->all());
    expect($second->viewData('stories'))->toBeEmpty();
    expect($second->viewData('catalogue')->pluck('id')->values()->all())->toBe($expected->slice(12)->values()->all());
    foreach ($newRecords->reverse()->take(12) as $record) {
        expect(substr_count($first->getContent(), '/insights/'.$record->slug.'"'))->toBe(1);
    }
    $this->get('/insights?page=3')->assertNotFound();
    $this->get('/insights?page=100001')->assertStatus(400);
});

it('uses only available editorial slots when there are a few eligible records', function (int $count) {
    $title = str_repeat('Long publication title ', 8).'ends here';
    foreach (range(1, $count) as $number) {
        insightsPublicRecord(['title' => $title.' '.$number, 'author' => null]);
    }

    $page = $this->get('/insights')->assertOk()->assertSee($title.' '.$count)->assertDontSee('Gold-Cheers Team');
    expect($page->viewData('stories'))->toHaveCount($count);
    expect($page->viewData('catalogue'))->toBeEmpty();
    expect(str_contains($page->getContent(), 'Latest updates'))->toBe($count > 1);
})->with([1, 2, 3]);

it('renders a text-led card when the legacy category relation and tags are absent', function () {
    $record = insightsPublicRecord(['author' => null]);
    $record->setRelation('category', null);

    $card = $this->view('frontend.insights.card', ['item' => $record, 'presentation' => app(Presentation::class)]);
    $card->assertSee($record->title)->assertSee('insight-card--text')->assertDontSee('Company News')->assertDontSee('Article tags');
});

it('combines literal keyword, category and topic filters without exposing private content or retaining unrecognised input', function () {
    $topic = InsightTag::create(['name' => 'Synthetic topic']);
    $other = InsightCategory::create(['name' => 'Other category']);
    $eligible = insightsPublicRecord(['title' => 'Literal %_ edition']);
    $private = insightsPublicRecord(['title' => 'Private %_ edition', 'status' => 'draft']);
    $different = insightsPublicRecord(['title' => 'Other %_ edition', 'category_id' => $other->id]);
    foreach ([$eligible, $private, $different] as $record) {
        $record->tags()->attach($topic);
    }
    insightsPublicRecord(['title' => 'Untagged %_ edition']);

    $url = '/insights?'.http_build_query(['category' => $eligible->category_id, 'tag' => $topic->id, 'q' => '%_']);
    $this->get($url)->assertOk()->assertHeader('X-Robots-Tag', 'noindex,follow')
        ->assertSee('Literal %_ edition')->assertSee('Topic: Synthetic topic')->assertDontSee('Latest stories')
        ->assertDontSee('Private %_ edition')->assertDontSee('Other %_ edition')->assertDontSee('Untagged %_ edition');
    $this->get('/insights?tag=')->assertOk()->assertSee('Latest stories');
    $this->get('/insights?tag=99999')->assertOk()->assertSee('No matching insights')->assertSee('Clear filters');
    $this->getJson('/insights?tag[]=x')->assertUnprocessable();
    $this->get('/insights?tag[]=x')->assertStatus(400);
});

it('generates unique safe article anchors and normalises legacy headings in the rendered copy', function () {
    $record = insightsPublicRecord(['author' => null]);
    $original = '<h1 id="legacy-anchor">Editorial heading</h1><p>'.str_repeat('Digital systems support a practical workflow. ', 36)
        .'</p><h2>重复标题</h2><h3>重复标题</h3><h2 id="header">Reserved heading</h2>'
        .'<table><caption>Synthetic figures</caption><tr><th scope="col">Column</th><td>Value</td></tr></table><pre>Long data</pre>';
    DB::table('insights')->where('id', $record->id)->update(['content' => $original]);
    $page = $this->get('/insights/'.$record->slug)->assertOk()->assertSee('In this article')->assertSee('href="#legacy-anchor"', false)
        ->assertSee('id="legacy-anchor"', false)->assertSee('Scrollable table')->assertSee('Scrollable code block')->assertSee('2 min read')
        ->assertDontSee('class="consult-hero"', false);
    $outline = $page->viewData('reading')['toc'];
    expect(array_column($outline, 'id'))->toBe(['legacy-anchor', 'insight-section-重复标题', 'insight-section-重复标题-2', 'insight-section-reserved-heading']);
    expect(preg_match_all('/<h1\b/i', $page->getContent()))->toBe(1);
    expect(substr_count($page->getContent(), 'id="header"'))->toBe(1);
    expect($record->fresh()->getRawOriginal('content'))->toBe($original);
    $brief = insightsPublicRecord(['title' => 'Brief note']);
    $this->get('/insights/'.$brief->slug)->assertOk()->assertDontSee('In this article');
});

it('reserves the related stories heading while keeping legacy article contents links unique', function () {
    $record = insightsPublicRecord();
    insightsPublicRecord(['title' => 'Related editorial story']);
    $original = '<h2 id="insight-related">Article discussion</h2><h2 id="legacy-anchor">Legacy heading</h2><p>'
        .str_repeat('Digital systems support a practical workflow. ', 36).'</p>';
    DB::table('insights')->where('id', $record->id)->update(['content' => $original]);

    $page = $this->get('/insights/'.$record->slug)->assertOk()->assertSee('Continue reading.')
        ->assertSee('href="#legacy-anchor"', false)->assertSee('id="legacy-anchor"', false);
    expect(substr_count($page->getContent(), 'id="insight-related"'))->toBe(1);
    $page->assertSee('href="#insight-section-article-discussion"', false)
        ->assertSee('<h2 id="insight-section-article-discussion">Article discussion</h2>', false);
    expect(array_column($page->viewData('reading')['toc'], 'id'))
        ->toBe(['insight-section-article-discussion', 'legacy-anchor']);
    expect($record->fresh()->getRawOriginal('content'))->toBe($original);
});

it('shares the same verified canonical URL as the article head and ranks related records by category before topic', function () {
    $insight = insightsPublicRecord(['slug' => 'canonical-news']);
    $topic = InsightTag::create(['name' => 'Shared topic']);
    $other = InsightCategory::create(['name' => 'Other']);
    $insight->tags()->attach($topic);
    $older = insightsPublicRecord(['title' => 'Older same category', 'published_at' => now()->subDays(4)]);
    $tagged = insightsPublicRecord(['title' => 'Newer shared topic', 'category_id' => $other->id]);
    $tagged->tags()->attach($topic);
    $withdrawn = insightsPublicRecord(['title' => 'Related archived sentinel', 'category_id' => $other->id, 'status' => 'archived']);
    $withdrawn->tags()->attach($topic);
    $canonical = 'https://goldcheers.com.my/insights/preferred';
    SeoEntry::create(['reference' => 'insight:'.$insight->id, 'values' => ['canonical' => $canonical]]);
    $page = $this->get('/insights/canonical-news')->assertOk()->assertSee('rel="canonical" href="'.$canonical.'"', false)
        ->assertSee('https://www.linkedin.com/sharing/share-offsite/?url='.rawurlencode($canonical), false)
        ->assertSee('https://www.facebook.com/sharer/sharer.php?u='.rawurlencode($canonical), false)
        ->assertSee('https://api.whatsapp.com/send?text='.rawurlencode($canonical), false)
        ->assertDontSee($withdrawn->title);
    expect($page->viewData('related')->modelKeys())->toBe([$older->id, $tagged->id]);
    expect(substr_count($page->getContent(), '"BlogPosting"'))->toBe(1);
});
