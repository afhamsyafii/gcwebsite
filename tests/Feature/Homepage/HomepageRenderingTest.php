<?php

use App\Models\Accomplishment;
use App\Models\Insight;
use App\Models\InsightCategory;
use App\Models\Institution;
use App\Models\Partner;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

function homepageInsight(InsightCategory $category, string $title, array $attributes = []): Insight
{
    return Insight::create($attributes + [
        'category_id' => $category->id,
        'uuid' => (string) Str::uuid(),
        'title' => $title,
        'slug' => Str::slug($title),
        'content' => '<p>A synthetic editorial excerpt.</p>',
        'status' => 'published',
    ]);
}

function homepageProduct(string $name, array $attributes = []): Product
{
    return Product::create($attributes + [
        'product_name' => $name,
        'product_type' => 'Cloud',
        'product_group' => 'Business',
        'product_desc' => 'A synthetic product.',
        'status' => true,
    ]);
}

it('uses one eligible Insight query and orders by effective publication date with a stable tie-breaker', function () {
    $this->freezeTime();
    $category = InsightCategory::create(['name' => 'Verified company news']);
    homepageInsight($category, 'Older listing date', ['published_at' => now()->subDays(7), 'created_at' => now()]);
    homepageInsight($category, 'Newest effective publication', ['published_at' => now()->subDay(), 'created_at' => now()->subMonth(), 'featured_image' => 'insights/missing.png']);
    homepageInsight($category, 'Legacy effective date', ['created_at' => now()->subDays(3)]);
    homepageInsight($category, 'Tie resolved by ID', ['published_at' => now()->subDays(7), 'created_at' => now()->subYear()]);
    homepageInsight($category, 'Scheduled sentinel', ['published_at' => now()->addMinute()]);
    homepageInsight($category, 'Draft sentinel', ['status' => 'draft']);
    homepageInsight($category, 'Archived sentinel', ['status' => 'archived']);
    homepageInsight($category, 'Invalid slug sentinel', ['slug' => '../legacy/sentinel']);
    homepageInsight($category, 'Blank body sentinel', ['content' => '']);

    DB::enableQueryLog();
    DB::flushQueryLog();
    $response = $this->get('/');
    $queries = collect(DB::getQueryLog())->pluck('query');
    DB::disableQueryLog();

    $response->assertOk()->assertSeeInOrder(['Newest effective publication', 'Legacy effective date', 'Tie resolved by ID', 'Older listing date'])
        ->assertSee('Verified company news')->assertSee('datetime="'.now()->subDay()->toDateString().'"', false)
        ->assertSee('in-image-placeholder', false)->assertDontSee('insights/missing.png', false)
        ->assertDontSee('Scheduled sentinel')->assertDontSee('Draft sentinel')->assertDontSee('Archived sentinel')
        ->assertDontSee('Invalid slug sentinel')->assertDontSee('Blank body sentinel');
    expect($queries->filter(fn ($query) => str_contains($query, 'from "insights"'))->count())->toBe(1);
    expect($queries->filter(fn ($query) => str_contains($query, 'from "insight_categories"'))->count())->toBe(1);
    $this->get('/insights/newest-effective-publication')->assertOk();
    $this->get('/insights/scheduled-sentinel')->assertNotFound();
});

it('chooses the lowest active product ID as flagship and uses safe links and image fallbacks', function () {
    Storage::fake('public');
    Storage::disk('public')->put('products/valid image.png', file_get_contents(public_path('img/default-logo.png')));
    homepageProduct('Inactive product sentinel', ['status' => false]);
    homepageProduct('First active flagship', ['file_path' => 'products/absent.png', 'product_url' => '/software-solutions']);
    homepageProduct('Second active product', ['file_path' => 'products/valid image.png', 'product_url' => 'example.test/product']);
    homepageProduct('Third active product', ['product_url' => 'javascript:alert(1)']);
    homepageProduct('Fourth active product');
    homepageProduct('Fifth active product');
    homepageProduct('Sixth active product off homepage');

    $response = $this->get('/')->assertOk()
        ->assertSeeInOrder(['First active flagship', 'Second active product', 'Third active product', 'Fourth active product', 'Fifth active product'])
        ->assertDontSee('Inactive product sentinel')->assertDontSee('Sixth active product off homepage')
        ->assertDontSee('products/absent.png', false)->assertDontSee('javascript:', false)
        ->assertSee('bi-grid-fill', false)->assertSee('/storage/products/valid%20image.png', false)
        ->assertSee('rel="noopener noreferrer"', false)->assertSee('https://example.test/product', false);
    $dom = new DOMDocument;
    @$dom->loadHTML($response->getContent());
    $xpath = new DOMXPath($dom);
    expect($xpath->query('//article[contains(concat(" ", normalize-space(@class), " "), " product-bento-card ")]')->length)->toBe(5);
    expect(trim($xpath->evaluate('string(//article[contains(@class,"product-bento-featured")]//h3)')))->toBe('First active flagship');
});

it('uses safe logo paths and keeps invalid or inactive logos out of the homepage', function () {
    Storage::fake('public');
    Storage::disk('public')->put('logos/valid.png', file_get_contents(public_path('img/default-logo.png')));
    Partner::create(['partner_name' => 'Valid business partner', 'file_path' => 'logos/valid.png']);
    Partner::create(['partner_name' => 'Missing logo sentinel', 'file_path' => 'logos/absent.png']);
    Institution::create(['institution_name' => 'Invalid institution sentinel', 'file_path' => '../logos/valid.png']);
    Accomplishment::create(['accomplishment_name' => 'Inactive award sentinel', 'desc' => 'Test', 'file_path' => 'logos/valid.png', 'award_date' => now()->toDateString(), 'award_by' => 'Test', 'is_active' => false]);

    DB::enableQueryLog();
    DB::flushQueryLog();
    $response = $this->get('/');
    $queries = collect(DB::getQueryLog())->pluck('query');
    DB::disableQueryLog();

    $response->assertOk()->assertSee('Valid business partner')
        ->assertDontSee('Missing logo sentinel')->assertDontSee('Invalid institution sentinel')->assertDontSee('Inactive award sentinel');
    expect($queries->filter(fn ($query) => str_contains($query, 'from "partners"'))->count())->toBe(1);
});

it('renders a static poster in image mode and leaves empty CMS sections usable', function () {
    config(['homepage.hero.mode' => 'image']);
    $this->get('/')->assertOk()
        ->assertSee('Your Ideas Deserve a Better Reality.')
        ->assertSee('/img/homepage-hero-poster.webp', false)->assertSee('fetchpriority="high"', false)
        ->assertDontSee('<video id="homepage-hero-video"', false)
        ->assertDontSee('ts-partner-group', false)->assertDontSee('product-bento-featured', false)
        ->assertSee('Stay tuned for our latest technology', false);

    config(['homepage.hero.mode' => 'video']);
    $this->get('/')->assertOk()->assertSee('id="homepage-hero-video"', false)
        ->assertSee('preload="none"', false)->assertSee('data-src=', false)
        ->assertSee('data-webm-src=', false)
        ->assertSee('aria-controls="homepage-hero-video"', false)
        ->assertSee('aria-label="Play background video"', false);
});
