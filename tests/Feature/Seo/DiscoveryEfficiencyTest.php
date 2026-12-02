<?php

use App\Models\Insight;
use App\Models\InsightCategory;
use App\Models\SeoEntry;
use App\Models\SeoSetting;
use App\Services\Seo\SocialImage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

it('shares public article metadata with its headers and reads current overrides on later requests', function () {
    $category = InsightCategory::create(['name' => 'Discovery']);
    $article = Insight::create([
        'category_id' => $category->id, 'uuid' => Str::uuid(), 'title' => 'Public briefing',
        'slug' => 'public-briefing', 'content' => '<p>Current public content.</p>',
        'status' => 'published', 'published_at' => now()->subDay(),
    ]);
    $entry = SeoEntry::create(['reference' => 'insight:'.$article->id, 'values' => ['title' => 'First metadata', 'indexable' => true]]);
    $settings = SeoSetting::updateOrCreate(['id' => 1], ['values' => ['follow' => true]]);
    DB::enableQueryLog();
    try {
        $this->get('/insights/public-briefing')->assertOk()
            ->assertSee('<title>First metadata</title>', false)
            ->assertSee('<meta name="robots" content="index,follow">', false)
            ->assertHeader('X-Robots-Tag', 'index,follow');
        $queries = collect(DB::getQueryLog())->pluck('query');
    } finally {
        DB::disableQueryLog();
    }
    expect($queries->filter(fn ($query) => str_contains($query, 'seo_settings')))->toHaveCount(1);
    expect($queries->filter(fn ($query) => str_contains($query, 'seo_entries')))->toHaveCount(1);
    expect($queries->filter(fn ($query) => str_contains($query, 'insights') && str_contains($query, '"slug" =')))->toHaveCount(1);

    $entry->update(['values' => ['title' => 'Second metadata', 'indexable' => false]]);
    $settings->update(['values' => ['follow' => false]]);
    $this->get('/insights/public-briefing')->assertOk()
        ->assertSee('<title>Second metadata</title>', false)
        ->assertSee('<meta name="robots" content="noindex,nofollow">', false)
        ->assertHeader('X-Robots-Tag', 'noindex,nofollow');
    $this->get('/sitemap.xml')->assertDontSee('/insights/public-briefing', false);
    $article->update(['status' => 'archived']);
    $this->get('/insights/public-briefing')->assertNotFound();
});

it('batches sitemap overrides without inspecting social images and uses current publication state', function () {
    $category = InsightCategory::create(['name' => 'Sitemap scale']);
    $stamp = '2025-01-02 03:04:05';
    $rows = [];
    for ($i = 1; $i <= 215; $i++) {
        $rows[] = [
            'category_id' => $category->id, 'uuid' => (string) Str::uuid(),
            'title' => 'Synthetic sitemap item '.$i,
            'slug' => $i === 1 ? 'synthetic&edition' : 'synthetic-item-'.$i,
            'content' => '<p>Public fixture.</p>', 'status' => $i === 2 ? 'draft' : 'published',
            'published_at' => $i === 3 ? now()->addYear()->toDateTimeString() : $stamp,
            'created_at' => $stamp, 'updated_at' => $stamp,
        ];
    }
    foreach (array_chunk($rows, 60) as $batch) {
        DB::table('insights')->insert($batch);
    }
    $excluded = Insight::where('slug', 'synthetic-item-214')->firstOrFail();
    $removed = Insight::where('slug', 'synthetic-item-213')->firstOrFail();
    SeoEntry::create(['reference' => 'insight:'.$excluded->id, 'values' => ['indexable' => false]]);
    $alternate = Insight::where('slug', 'synthetic-item-215')->firstOrFail();
    SeoEntry::create(['reference' => 'insight:'.$alternate->id, 'values' => ['canonical' => 'https://goldcheers.com.my/contact-us']]);
    $this->mock(SocialImage::class, fn ($images) => $images->shouldNotReceive('resolve'));

    DB::enableQueryLog();
    try {
        $response = $this->get('/sitemap.xml')->assertOk()->assertSee('synthetic&amp;edition', false);
        $queries = collect(DB::getQueryLog())->pluck('query');
    } finally {
        DB::disableQueryLog();
    }
    expect($queries->filter(fn ($query) => str_contains($query, 'seo_settings')))->toHaveCount(1);
    expect($queries->filter(fn ($query) => str_contains($query, 'seo_entries')))->toHaveCount(2);
    expect($queries->filter(fn ($query) => str_contains($query, 'from "insights"')))->toHaveCount(2);
    $document = simplexml_load_string($response->getContent());
    $urls = [];
    foreach ($document->url as $entry) {
        $urls[(string) $entry->loc] = (string) $entry->lastmod;
    }
    expect($urls)->toHaveCount(count($document->url));
    expect($urls['https://goldcheers.com.my/insights/synthetic&edition'])->toBe('2025-01-02T03:04:05+00:00');
    foreach ([2, 3, 214, 215] as $id) {
        expect($urls)->not->toHaveKey('https://goldcheers.com.my/insights/synthetic-item-'.$id);
    }

    $removed->update(['status' => 'archived']);
    $this->get('/sitemap.xml')->assertOk()->assertDontSee('/insights/synthetic-item-213', false);
});
