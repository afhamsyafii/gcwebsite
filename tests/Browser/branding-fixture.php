<?php

use App\Models\CompanyDetails;
use App\Models\User;
use App\Services\RbacAdministration;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Tests\Support\BrandingFixtures as BF;

if (getenv('APP_ENV') !== 'testing' || getenv('DB_CONNECTION') !== 'sqlite' || ! str_starts_with((string) getenv('DB_DATABASE'), '/tmp/gc-phase2b-browser-') || getenv('MAIL_MAILER') !== 'array' || getenv('QUEUE_CONNECTION') !== 'database') {
    throw new RuntimeException('Isolated synthetic branding fixture required.');
}
require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (($argv[1] ?? '') === '--revoke') {
    $root = User::where('email', 'root@branding.test')->firstOrFail();
    $u = User::where('email', 'operator@branding.test')->firstOrFail();
    app(RbacAdministration::class)->assign($root, $u, ['roles' => [], 'cms_access' => false, 'is_active' => true]);
    echo "Synthetic operator revoked.\n";
    exit;
}
if (User::exists() || CompanyDetails::exists()) {
    throw new RuntimeException('Empty migrated synthetic database required; fixture never clears records.');
}
if (! file_exists(public_path('storage')) && ! is_link(public_path('storage'))) {
    Artisan::call('storage:link');
}
$root = User::factory()->create(['email' => 'root@branding.test', 'password' => Hash::make('synthetic-branding-password')]);
Artisan::call('rbac:super-admin', ['user' => $root->id, '--reviewed' => true]);
$root->refresh();
foreach (['reader' => ['settings.view'], 'operator' => ['settings.view', 'settings.update']] as $name => $permissions) {
    $role = app(RbacAdministration::class)->role($root, null, ['name' => 'Branding '.$name, 'permissions' => $permissions]);
    $u = User::factory()->create(['email' => $name.'@branding.test', 'password' => Hash::make('synthetic-branding-password')]);
    app(RbacAdministration::class)->assign($root, $u, ['roles' => [$role->id], 'cms_access' => true, 'is_active' => true]);
}
$folder = '/tmp/gc-branding-browser-files';
if (! is_dir($folder)) {
    mkdir($folder, 0700, true);
}file_put_contents($folder.'/logo.png', BF::bytes());
file_put_contents($folder.'/favicon.ico', BF::ico('dib'));
file_put_contents($folder.'/bad.ico','inert invalid ICO');
echo "Synthetic branding accounts/files ready; no company row created.\n";
