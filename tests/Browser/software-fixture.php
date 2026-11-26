<?php

use App\Models\CompanyDetails;
use App\Models\Menu;
use App\Models\Product;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

if (getenv('APP_ENV') !== 'testing' || getenv('DB_CONNECTION') !== 'sqlite'
    || ! str_starts_with((string) getenv('DB_DATABASE'), '/tmp/gc-software-catalogue-')
    || getenv('MAIL_MAILER') !== 'array' || getenv('QUEUE_CONNECTION') !== 'database') {
    throw new RuntimeException('An isolated synthetic software catalogue is required.');
}

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
set_exception_handler(static function (Throwable $error): void {
    fwrite(STDERR, $error->getMessage().PHP_EOL);
    exit(1);
});

if (Product::exists() || CompanyDetails::exists()) {
    throw new RuntimeException('Use a newly migrated synthetic database.');
}
if (! file_exists(public_path('storage')) && ! is_link(public_path('storage'))) {
    Artisan::call('storage:link');
}

CompanyDetails::create(['company_name' => 'Gold-Cheers Holding (M) Sdn. Bhd.', 'brand_name' => 'Gold-Cheers']);
$menu = Menu::create(['menu_name' => 'Public navigation', 'location_name' => 'header', 'visibility' => true]);
foreach (['/' => 'Home', '/about-us' => 'About Us', '/services' => 'Services', '/software-solutions' => 'Software Solutions', '/insights' => 'Insights', '/careers' => 'Careers'] as $path => $label) {
    $menu->items()->create(['item_name' => $label, 'url' => $path, 'visibility' => true, 'sort_order' => $menu->items()->count()]);
}

function softwareFixtureLogo(string $name, array $color, array $segments): string
{
    $image = imagecreatetruecolor(160, 160);
    imagealphablending($image, false);
    imagesavealpha($image, true);
    imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
    $ink = imagecolorallocate($image, ...$color);
    imagesetthickness($image, 9);
    foreach ($segments as [$x1, $y1, $x2, $y2]) {
        imageline($image, $x1, $y1, $x2, $y2, $ink);
        imagefilledellipse($image, $x1, $y1, 9, 9, $ink);
        imagefilledellipse($image, $x2, $y2, 9, 9, $ink);
    }
    ob_start();
    imagepng($image);
    $bytes = ob_get_clean();
    $path = 'software-browser-fixtures/'.$name.'.png';
    Storage::disk('public')->put($path, $bytes);

    return $path;
}

$ledger = softwareFixtureLogo('ledgerworks', [0, 90, 200], [
    [43, 32, 117, 32], [43, 32, 43, 128], [117, 32, 117, 128], [43, 128, 117, 128],
    [58, 55, 101, 55], [59, 76, 73, 76], [87, 76, 101, 76], [59, 96, 73, 96], [87, 96, 101, 96],
]);
$signal = softwareFixtureLogo('signal-assist', [97, 64, 159], [
    [28, 83, 58, 83], [58, 83, 75, 42], [75, 42, 92, 117], [92, 117, 108, 68], [108, 68, 132, 68],
]);
$ops = softwareFixtureLogo('opsguard', [15, 111, 86], [
    [80, 28, 120, 46], [120, 46, 114, 101], [114, 101, 80, 131], [80, 131, 46, 101],
    [46, 101, 40, 46], [40, 46, 80, 28], [64, 79, 76, 91], [76, 91, 97, 69],
]);

$fixtures = [
    ['LedgerWorks', 'Accounting & Finance', 'Simplify accounting, financial reporting and digital invoicing. Give teams one place to manage payments, review reporting and prepare for month-end reconciliation without switching between tools.', 'https://example.test/ledgerworks', $ledger, ['General ledger', 'Digital invoicing', 'Financial reporting', 'Payment reminders', 'Audit exports']],
    ['Signal Assist', 'Artificial Intelligence', 'Help your teams find company knowledge and turn routine requests into clear next steps.', 'https://example.test/signal', $signal, ['AI assistant', 'Knowledge retrieval', 'Workflow routing']],
    ['OpsGuard', 'Business Management', 'Keep operational tasks, approvals and oversight together in one workspace.', 'https://example.test/opsguard', $ops, ['Task management', 'Approval flows', 'Activity tracking']],
    ['Campus Desk', 'Education', 'Organise staff requests and campus administration in a single place.', null, 'missing-fixture-logo.png', []],
];

foreach ($fixtures as [$name, $category, $description, $url, $logo, $features]) {
    $product = Product::create([
        'product_name' => $name, 'product_type' => $category, 'product_group' => 'General Product',
        'product_desc' => $description, 'product_url' => $url, 'file_path' => $logo, 'status' => true,
    ]);
    foreach ($features as $order => $feature) {
        $product->features()->create(['feature_title' => $feature, 'sort_order' => $order]);
    }
    if ($name === 'LedgerWorks') {
        foreach ([
            ['Starter', 79, 'month', "General ledger and invoicing\nEmail support", false, true],
            ['Growth', 149, 'month', "Reporting and payment reminders\nPriority support", true, true],
            ['Business', 1790, 'year', "Multi-team access\nAudit exports and onboarding", false, true],
            ['Retired plan', 399, 'year', 'Historical pricing', false, false],
        ] as [$plan, $price, $duration, $details, $popular, $active]) {
            $product->pricing()->create([
                'pricing_name' => $plan, 'price' => $price, 'pricing_duration' => $duration,
                'pricing_details' => $details, 'is_popular' => $popular, 'status' => $active,
            ]);
        }
    }
}
Product::create(['product_name' => 'Internal archive', 'product_type' => 'Hidden category', 'product_group' => 'General Product', 'status' => false]);
