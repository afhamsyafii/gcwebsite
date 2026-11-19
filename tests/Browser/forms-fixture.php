<?php

use App\Models\Page;
use App\Models\User;
use App\Security\Rbac;
use Illuminate\Contracts\Console\Kernel;

if (getenv('APP_ENV') !== 'testing' || getenv('DB_CONNECTION') !== 'sqlite' || ! str_starts_with((string) getenv('DB_DATABASE'), '/tmp/gc-phase2b-browser-') || getenv('MAIL_MAILER') !== 'array' || getenv('QUEUE_CONNECTION') !== 'database') {
    throw new RuntimeException('Isolated synthetic Forms browser environment required.');
}
require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
// The existing trusted staff fixture supplies synthetic root and Viewer accounts.
if (! Rbac::isSuper(User::where('email', 'root@phase2b.test')->firstOrFail())) {
    throw new RuntimeException('Synthetic root required.');
}
Page::create(['page_name' => 'Forms embedding fixture', 'slug' => 'forms-embedding-fixture', 'page_content' => '<p>[[form:browser-enquiry]]</p>', 'is_active' => true]);
echo "Synthetic Forms embedding page prepared.\n";
