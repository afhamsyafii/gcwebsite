<?php

use App\Models\KnowledgeCategory;
use App\Models\Page;
use App\Models\User;
use App\Security\Rbac;
use Illuminate\Contracts\Console\Kernel;

if (getenv('APP_ENV') !== 'testing' || getenv('DB_CONNECTION') !== 'sqlite' || ! str_starts_with((string) getenv('DB_DATABASE'), '/tmp/gc-phase2b-browser-') || getenv('MAIL_MAILER') !== 'array' || getenv('QUEUE_CONNECTION') !== 'database') {
    throw new RuntimeException('Isolated synthetic Knowledge browser environment required.');
}
require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! Rbac::isSuper(User::where('email', 'root@phase2b.test')->firstOrFail()) || KnowledgeCategory::exists()) {
    throw new RuntimeException('Fresh synthetic root and module required.');
}
Page::create(['page_name' => 'FAQ reuse fixture', 'slug' => 'faq-reuse-fixture', 'page_content' => '<p>[[faq:browser-faq]]</p>', 'is_active' => true]);
echo "Synthetic FAQ reuse page prepared.\n";
