<?php

use App\Models\User;
use App\Notifications\StaffMessage;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (getenv('MAIL_MAILER') !== 'array' || getenv('QUEUE_CONNECTION') !== 'database' || getenv('APP_ENV') !== 'testing' || getenv('DB_CONNECTION') !== 'sqlite' || ! str_starts_with(getenv('DB_DATABASE'), '/tmp/gc-phase2b-browser-')) {
    throw new RuntimeException('Isolated fixture database required');
}
if (User::where('email', 'not like', '%@phase2b.test')->exists()) {
    throw new RuntimeException('Only synthetic staff UI accounts are permitted');
}
Notification::fake();
while ($job = app('queue')->connection('database')->pop()) {
    $job->fire();
    if (! $job->isDeleted()) {
        $job->delete();
    }
}
$messages = Notification::sent(new AnonymousNotifiable, StaffMessage::class);
$links = [];
foreach ($messages as $message) {
    $mail = $message->toMail(new AnonymousNotifiable);
    if ($mail->actionUrl) {
        $links[] = ['kind' => $message->kind, 'link' => $mail->actionUrl, 'expiry_text' => $message->kind === 'verify-email' ? implode(' ', $mail->outroLines) : null];
    }
}
// Captured directly into the browser test process's memory, never a log or file.
echo json_encode($links, JSON_THROW_ON_ERROR);
