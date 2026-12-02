<?php

use App\Models\Accomplishment;
use App\Models\Career;
use App\Models\CompanyDetails;
use App\Models\Insight;
use App\Models\InsightCategory;
use App\Models\Institution;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeCategory;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Product;
use App\Models\Service;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

if (getenv('APP_ENV') !== 'testing' || getenv('DB_CONNECTION') !== 'sqlite'
    || ! str_starts_with((string) getenv('DB_DATABASE'), '/tmp/gc-phase2b-browser-homepage-')
    || getenv('MAIL_MAILER') !== 'array' || getenv('QUEUE_CONNECTION') !== 'database') {
    throw new RuntimeException('Isolated synthetic homepage environment required.');
}

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
set_exception_handler(static function (Throwable $error): void {
    fwrite(STDERR, $error->getMessage().PHP_EOL);
    exit(1);
});
$variant = $argv[1] ?? 'large';
[$education, $business] = match ($variant) {
    'empty' => [0, 0],
    'small' => [1, 2],
    'threshold' => [3, 4],
    'large' => [9, 8],
};

if (CompanyDetails::exists() || Partner::exists() || Insight::exists()) {
    throw new RuntimeException('Use a newly migrated synthetic database.');
}
if (! is_link(public_path('storage'))) {
    Artisan::call('storage:link');
}
CompanyDetails::create(['company_name' => 'Gold-Cheers Holding', 'brand_name' => 'Gold-Cheers']);
if ($variant === 'empty') {
    exit;
}

foreach (['home-qa/logo.png' => 'default-logo.png', 'home-qa/emblem.png' => 'Logo SME Corp.png',
    'home-qa/service.jpg' => 'photo-1451187580459-43490279c0fa.jpg', 'insights/home-qa.png' => 'architecture.png'] as $target => $source) {
    $disk = Storage::disk('public');
    if (! $disk->exists($target)) {
        $disk->put($target, file_get_contents(public_path('img/'.$source)));
    }
}

for ($index = 1; $index <= $education; $index++) {
    Institution::create(['institution_name' => 'Synthetic Education Partner '.$index, 'file_path' => 'home-qa/emblem.png']);
}
for ($index = 1; $index <= $business; $index++) {
    Partner::create(['partner_name' => 'Synthetic Business Partner '.$index, 'file_path' => 'home-qa/logo.png']);
}

Accomplishment::create(['accomplishment_name' => 'Synthetic Recognition', 'desc' => 'Sample recognition',
    'file_path' => 'home-qa/emblem.png', 'award_date' => now()->toDateString(), 'award_by' => 'Test institution']);

foreach (['Enterprise Software', 'Process Consulting', 'Technology Integration'] as $index => $title) {
    Service::create(['service_title' => $title, 'service_slug' => Str::slug($title), 'service_desc' => 'Practical digital implementation for your business.',
        'service_content' => '<p>Synthetic service for visual verification.</p>', 'file_path' => $index === 0 ? 'home-qa/service.jpg' : '',
        'service_icon' => '']);
}

foreach (['Inactive Product', 'Operations Suite', 'Finance Essentials', 'Workflow Hub', 'Cloud Connect'] as $index => $name) {
    $product = Product::create(['product_name' => $name, 'product_type' => 'Cloud', 'product_group' => 'Business',
        'product_desc' => 'Connect teams and simplify day-to-day operations with a flexible workspace.',
        'product_url' => 'https://example.test/product', 'status' => $index > 0, 'file_path' => $index === 2 ? 'home-qa/logo.png' : 'home-qa/missing.png']);
    $product->features()->create(['feature_title' => 'Connected workflows', 'sort_order' => 1]);
}
$category = InsightCategory::create(['name' => 'Company News']);
foreach (['A practical guide to change', 'Technology planning for teams', 'A better digital workflow', 'Working together', 'Scheduled sentinel', 'Draft sentinel'] as $index => $title) {
    Insight::create(['category_id' => $category->id, 'uuid' => (string) Str::uuid(), 'title' => $title,
        'slug' => Str::slug($title), 'content' => '<p>Practical perspectives on business technology and modern operations.</p>',
        'featured_image' => $index === 0 ? 'insights/home-qa.png' : 'insights/missing.png',
        'created_at' => now()->subDays(4 - $index), 'published_at' => $index === 4 ? now()->addDay() : now()->subDays($index + 1),
        'status' => $index === 5 ? 'draft' : 'published']);
}

Career::create(['uuid' => (string) Str::uuid(), 'career_title' => 'Test Engineer', 'career_description' => '<p>Synthetic vacancy.</p>',
    'slug' => 'test-engineer', 'employment_type' => 'Full-Time', 'work_type' => 'Remote', 'status' => 'open']);
$knowledge = KnowledgeCategory::create(['name' => 'Getting Started', 'slug' => 'getting-started']);
KnowledgeArticle::create(['category_id' => $knowledge->id, 'title' => 'Synthetic Guide', 'slug' => 'synthetic-guide',
    'excerpt' => 'A short sample guide.', 'content' => '<p>Local visual fixture.</p>', 'status' => 'published', 'published_at' => now()->subDay()]);
Page::create(['page_name' => 'Synthetic Custom Page', 'slug' => 'synthetic-custom-page', 'is_active' => true, 'page_content' => '<p><a class="glightbox" href="/services">Open service catalogue</a></p>']);

$menu = Menu::create(['menu_name' => 'Public Navigation', 'location_name' => 'header', 'visibility' => true]);
$parent = $menu->items()->create(['item_name' => 'Explore', 'url' => '/services', 'visibility' => true, 'sort_order' => 0]);
foreach (['/about-us' => 'About Us', '/services' => 'Services', '/software-solutions' => 'Products', '/insights' => 'Insights', '/careers' => 'Careers', '/contact-us' => 'Contact'] as $url => $label) {
    MenuItem::create(['menu_id' => $menu->id, 'parent_id' => $parent->id, 'item_name' => $label, 'url' => $url, 'visibility' => true, 'sort_order' => 1]);
}
