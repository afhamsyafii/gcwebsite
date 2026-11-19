<?php

use App\Models\Service;
use App\Models\User;
use App\Security\Rbac;
use App\Services\CmsPublishing;
use Illuminate\Contracts\Console\Kernel;

if (getenv('APP_ENV') !== 'testing' || getenv('DB_CONNECTION') !== 'sqlite' || ! str_starts_with((string) getenv('DB_DATABASE'), '/tmp/gc-phase2b-browser-') || getenv('MAIL_MAILER') !== 'array') {
    throw new RuntimeException('Isolated synthetic SEO browser environment required.');
}
require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$root = User::where('email', 'root@phase2b.test')->firstOrFail();
if (! Rbac::isSuper($root)) {
    throw new RuntimeException('Synthetic root required.');
}
app(CmsPublishing::class)->page($root, $root->auth_version, null, ['page_name' => 'SEO fixture article', 'page_content' => '<p>Public WYSIWYG content for SEO browser verification.</p>', 'is_active' => true]);
Service::create(['service_slug' => 'seo-consulting', 'service_title' => 'SEO fixture consulting', 'service_desc' => 'Synthetic consulting service', 'service_icon' => 'bi bi-star', 'file_path' => '', 'service_content' => '<p>Public synthetic service content.</p>']);
echo "Synthetic SEO content prepared.\n";
