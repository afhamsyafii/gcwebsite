<?php

use App\Models\Career;
use App\Models\CareerApplication;
use App\Models\CareerSubmissionReceipt;
use App\Models\User;
use App\Security\Rbac;
use App\Services\Careers\Vacancies;
use Illuminate\Contracts\Console\Kernel;

if (getenv('APP_ENV') !== 'testing' || getenv('DB_CONNECTION') !== 'sqlite' || ! str_starts_with((string) getenv('DB_DATABASE'), '/tmp/gc-phase2b-browser-') || getenv('MAIL_MAILER') !== 'array' || getenv('QUEUE_CONNECTION') !== 'database') {
    throw new RuntimeException('Isolated synthetic Careers browser environment required.');
}
require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$root = User::where('email', 'root@phase2b.test')->firstOrFail();
if (! Rbac::isSuper($root)) {
    throw new RuntimeException('Synthetic root required.');
}
if (($argv[1] ?? '') === '--assert-submitted') {
    if (CareerApplication::count() !== 1 || CareerSubmissionReceipt::count() !== 1) {
        throw new RuntimeException('Unexpected synthetic submission count');
    }echo "Synthetic receipt checked.\n";
    exit;
}
if (Career::exists()) {
    throw new RuntimeException('Fresh synthetic vacancy fixture required.');
}
$save = fn ($title, $type, $status = 'open') => app(Vacancies::class)->save($root, $root->auth_version, null, ['career_title' => $title, 'career_description' => '<h2>Build useful systems</h2><p>Collaborate on business technology with Gold-Cheers.</p>', 'employment_type' => 'Full-Time', 'work_type' => $type, 'status' => $status]);
$job = $save('Software Engineer', 'Hybrid');
$job->update(['slug' => 'software-engineer']);
for ($i = 1; $i <= 10; $i++) {
    $save('Technology role '.$i, 'Remote');
}$save('Closed vacancy sentinel', 'On-site', 'closed');
echo "Synthetic Careers fixture prepared.\n";
