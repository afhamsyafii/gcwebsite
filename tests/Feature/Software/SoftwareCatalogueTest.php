<?php

use App\Models\Product;
use App\Models\SeoEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

function catalogueProduct(array $attributes = []): Product
{
    return Product::create($attributes + [
        'product_name' => 'Catalogue fixture',
        'product_type' => 'Operations',
        'product_group' => 'General Product',
        'product_desc' => 'A synthetic product description.',
        'status' => true,
    ]);
}

it('displays eligible products and deduplicates and orders categories from active product types', function () {
    catalogueProduct(['product_name' => 'First product', 'product_type' => 'Zonal  systems']);
    catalogueProduct(['product_name' => 'Archived product', 'product_type' => 'Private category', 'status' => false]);
    catalogueProduct(['product_name' => 'Third product', 'product_type' => 'Accounting & Finance']);
    catalogueProduct(['product_name' => 'Fourth product', 'product_type' => '  zonal systems ']);
    catalogueProduct(['product_name' => 'Fifth product', 'product_type' => null]);

    $html = $this->get('/software-solutions')->assertOk()
        ->assertSeeInOrder(['First product', 'Third product', 'Fourth product', 'Fifth product'])
        ->assertSeeInOrder(['All Products', 'Accounting & Finance', 'Uncategorised', 'Zonal systems'])
        ->assertSee('4 solutions')->assertDontSee('Archived product')->assertDontSee('Private category')
        ->getContent();
    expect(substr_count($html, 'data-software-filter="zonal systems"'))->toBe(1);
    expect(substr_count($html, '<h1'))->toBe(1);
});

it('loads features and active pricing in a fixed number of catalogue queries', function () {
    $product = catalogueProduct();
    catalogueProduct(['product_name' => 'Other product']);
    foreach (['Fifth feature', 'Fourth feature', 'Third feature', 'Second feature', 'First feature'] as $index => $feature) {
        $product->features()->create(['feature_title' => $feature, 'sort_order' => 4 - $index]);
    }
    $plans = $product->pricing();
    $plans->create(['pricing_name' => 'Growth plan', 'price' => 135.5, 'pricing_duration' => 'month', 'is_popular' => true, 'pricing_details' => "Team access\nPriority support"]);
    $plans->create(['pricing_name' => 'Hidden plan', 'price' => 12, 'pricing_duration' => 'month', 'status' => false]);
    $plans->create(['pricing_name' => 'Annual plan', 'price' => 1149, 'pricing_duration' => 'year', 'status' => true]);

    DB::enableQueryLog();
    DB::flushQueryLog();
    try {
        $response = $this->get('/software-solutions');
        $queries = collect(DB::getQueryLog())->pluck('query');
    } finally {
        DB::disableQueryLog();
    }

    $response->assertOk()->assertSeeInOrder(['First feature', 'Second feature', 'Third feature', 'Fourth feature', '+1 more'])
        ->assertSee('Fifth feature')->assertSeeInOrder(['Growth plan', 'RM 135.50', 'month', 'Annual plan', 'RM 1,149.00', 'year'])
        ->assertSee('Most Popular')->assertSee('Priority support')->assertSee('Enquire About Pricing')
        ->assertDontSee('Hidden plan')->assertDontSee('Get Started');
    foreach (['products', 'product_features', 'product_pricing'] as $table) {
        expect($queries->filter(fn (string $query) => str_contains($query, 'from "'.$table.'"'))->count())->toBe(1);
    }
});

it('uses safe product URLs and raster images and escapes CMS labels and content', function () {
    Storage::fake('public');
    Storage::disk('public')->put('product_logo/catalogue logo.png', file_get_contents(public_path('img/default-logo.png')));
    $product = catalogueProduct([
        'product_name' => '<strong>Product label</strong>',
        'product_type' => '<strong>Category label</strong>',
        'product_desc' => '<strong>Product content</strong>',
        'product_url' => 'catalogue.example.test/product',
        'file_path' => 'product_logo/catalogue logo.png',
    ]);
    $product->features()->create(['feature_title' => '<strong>Feature label</strong>']);
    $product->pricing()->create(['pricing_name' => 'Public plan', 'price' => 50, 'pricing_duration' => 'month', 'pricing_details' => '<strong>Plan content</strong>']);
    catalogueProduct(['product_name' => 'Internal product', 'product_url' => '/contact-us']);
    catalogueProduct(['product_name' => 'Enquiry product', 'product_url' => 'file:///unavailable', 'file_path' => 'product_logo/missing.png']);

    $response = $this->get('/software-solutions')->assertOk()
        ->assertSee('https://catalogue.example.test/product', false)->assertSee('rel="noopener noreferrer"', false)
        ->assertSee('/storage/product_logo/catalogue%20logo.png', false)->assertSee('/img/default-logo.png', false)
        ->assertDontSee('file:///unavailable', false)->assertDontSee('product_logo/missing.png', false)
        ->assertSee('/contact-us#contact')->assertSee('Enquire Now')->assertSee('Visit Product Website');

    foreach (['Product label', 'Category label', 'Product content', 'Feature label', 'Plan content'] as $text) {
        $response->assertSee("<strong>$text</strong>")->assertDontSee("<strong>$text</strong>", false);
    }

    $dom = new DOMDocument;
    @$dom->loadHTML($response->getContent());
    $xpath = new DOMXPath($dom);
    $internal = $xpath->query('//article[.//h3="Internal product"]//a[contains(.,"Visit Product")]')->item(0);
    expect($internal->getAttribute('href'))->toBe('/contact-us');
    expect($internal->hasAttribute('target'))->toBeFalse();
});

it('keeps the catalogue and consultation available with an empty CMS and preserves route SEO', function () {
    SeoEntry::create(['reference' => 'route:software', 'values' => ['title' => 'Reviewed catalogue metadata']]);
    $this->get('/software-solutions')->assertOk()->assertHeader('X-Robots-Tag', 'index,follow')
        ->assertSee('<title>Reviewed catalogue metadata</title>', false)
        ->assertSee('<link rel="canonical" href="https://goldcheers.com.my/software-solutions">', false)
        ->assertSee('No software solutions are listed yet.')->assertSee('Contact Our Team')->assertDontSee('data-software-search', false);
    $this->get('/sitemap.xml')->assertOk()->assertSee('https://goldcheers.com.my/software-solutions');
    $this->get('/software-solutions/product')->assertNotFound();
    $this->get('/')->assertOk()->assertDontSee('build/assets/software-solutions-', false)->assertDontSee('data-software-catalogue', false);
});
