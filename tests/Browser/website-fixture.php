<?php

use App\Models\CompanyDetails;
use App\Models\Contact;
use App\Models\ContactReceipt;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Notification;
use App\Models\Product;
use App\Models\Service;
use App\Models\User;
use App\Security\Rbac;
use App\Services\RbacAdministration;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

if (getenv('APP_ENV') !== 'testing' || getenv('DB_CONNECTION') !== 'sqlite' || ! str_starts_with((string) getenv('DB_DATABASE'), '/tmp/gc-phase2b-browser-') || getenv('MAIL_MAILER') !== 'array' || getenv('QUEUE_CONNECTION') !== 'database') {
    throw new RuntimeException('Isolated synthetic website fixture required.');
}
require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$root = User::where('email', 'root@phase2b.test')->firstOrFail();
if (! Rbac::isSuper($root)) {
    throw new RuntimeException('Synthetic root required.');
}
if (($argv[1] ?? '') === '--assert-accepted') {
    if (Contact::count() !== 2 || ContactReceipt::count() !== 2 || Notification::whereIn('type', ['contact', 'quote'])->count() !== 2) {
        throw new RuntimeException('Duplicate or incomplete acceptance.');
    }
    echo "Two synthetic messages/receipts/notifications checked.\n";
    exit;
}
if (Contact::exists() || Service::exists() || Product::exists()) {
    throw new RuntimeException('Fresh synthetic modules required.');
}
if (! file_exists(public_path('storage')) && ! is_link(public_path('storage'))) {
    Artisan::call('storage:link');
}
CompanyDetails::first()->update([
    'email' => 'office@example.test', 'phone' => '+60 12-3456789', 'address' => "Suite 5 & 6, Synthetic Business Centre\nTest City",
    'operating_hour' => "Monday to Friday\n9 am to 5 pm", 'map_embed' => 'https://www.google.com/maps/embed?pb=synthetic',
]);
$s = Service::create(['service_title' => 'Synthetic Business Service', 'service_slug' => 'synthetic-business-service', 'service_desc' => 'Existing synthetic service description', 'service_content' => '<h2>Existing service format</h2><p>Existing business content.</p>', 'file_path' => 'missing-service.png', 'service_icon' => 'service_icons/legacy.png']);
$p = Product::create(['product_name' => 'Synthetic Software', 'product_group' => 'General', 'product_type' => 'Cloud', 'product_desc' => 'Existing synthetic product description', 'product_url' => 'https://example.test/software', 'file_path' => 'missing-product.png', 'status' => true]);
$p->features()->create(['feature_title' => 'Existing capability', 'sort_order' => 0]);
$p->pricing()->create(['pricing_name' => 'Existing Plan', 'price' => 12.5, 'pricing_duration' => 'month']);
$header = Menu::firstOrCreate(['location_name' => 'header'], ['menu_name' => 'Synthetic Navigation', 'visibility' => true]);
$parent = MenuItem::create(['menu_id' => $header->id, 'item_name' => 'Explore', 'url' => '/services', 'sort_order' => 0, 'visibility' => true]);
foreach (['/about-us' => 'About Us', '/services' => 'Business Services', '/software-solutions' => 'Software Solutions', '/insights' => 'Insights', '/careers' => 'Careers', '/contact-us' => 'Contact Us', '/knowledge-center' => 'Knowledge Center', '/faqs' => 'FAQs'] as $url => $label) {
    MenuItem::create(['menu_id' => $header->id, 'parent_id' => $parent->id, 'item_name' => $label, 'url' => $url, 'visibility' => true, 'sort_order' => 1]);
}
$role = app(RbacAdministration::class)->role($root, null, ['name' => 'Contact review fixture', 'permissions' => ['dashboard.view', 'contacts.view', 'notifications.view', 'notifications.update']]);
$reader = User::factory()->create(['name' => 'Synthetic Contact Reviewer', 'email' => 'contact-reader@phase2b.test', 'password' => Hash::make('synthetic-phase2b-browser-password')]);
app(RbacAdministration::class)->assign($root, $reader, ['roles' => [$role->id], 'cms_access' => true, 'is_active' => true]);
echo "Synthetic website fixture ready.\n";
