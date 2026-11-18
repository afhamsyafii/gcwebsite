<?php

use App\Models\CompanyDetails;
use App\Models\Role;
use App\Models\User;
use App\Security\Rbac;
use App\Services\RbacAdministration;
use App\Services\UserAccounts;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (getenv('MAIL_MAILER') !== 'array' || getenv('QUEUE_CONNECTION') !== 'database' || getenv('APP_ENV') !== 'testing' || getenv('DB_CONNECTION') !== 'sqlite' || ! str_starts_with(getenv('DB_DATABASE'), '/tmp/gc-phase2b-browser-')) {
    throw new RuntimeException('Isolated fixture database required');
}
if (($argv[1] ?? '') === '--expired-issuer-reservation') {
    if (User::where('email', 'not like', '%@phase2b.test')->exists()) {
        throw new RuntimeException('Only synthetic staff UI accounts are permitted');
    }
    $root = User::where('email', 'root@phase2b.test')->firstOrFail();
    app(UserAccounts::class)->profile($root, $root->auth_version, ['email' => 'issuer-reclaimed@phase2b.test'], null);
    $root->refresh();
    Rbac::mutate(fn () => $root->forceFill(['pending_email_expires_at' => now()->subMinute()])->save());
    echo "Synthetic expired issuer reservation prepared.\n";
    exit(0);
}
if (User::count() !== 0) {
    throw new RuntimeException('Use a fresh empty staff UI database');
}
CompanyDetails::create(['company_name' => 'Staff UI fixture', 'brand_name' => 'Gold-Cheers']);
$root = User::factory()->create(['name' => 'Staff Root Fixture', 'email' => 'root@phase2b.test', 'password' => Hash::make('synthetic-phase2b-browser-password')]);
Artisan::call('rbac:super-admin', ['user' => $root->id, '--reviewed' => true]);
$viewer = User::factory()->create(['name' => 'Viewer Fixture', 'email' => 'viewer@phase2b.test', 'password' => Hash::make('synthetic-phase2b-browser-password')]);
app(RbacAdministration::class)->assign($root->fresh(), $viewer, ['roles' => [Role::findByName('Viewer')->id], 'cms_access' => true, 'is_active' => true]);
for ($n = 1; $n <= 22; $n++) {
    User::factory()->create(['name' => 'Pagination fixture '.$n, 'email' => 'pagination-'.$n.'@phase2b.test']);
}
