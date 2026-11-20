<?php

use App\Models\Contact;
use App\Models\ContactReceipt;
use App\Models\Notification;
use App\Security\Rbac;
use App\Services\Website\ContactSubmissions;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

// Exercise the real encrypted database queue after the acceptance transaction commits.
try {
    if (getenv('APP_ENV') !== 'testing' || getenv('DB_CONNECTION') !== 'sqlite' || ! str_starts_with((string) getenv('DB_DATABASE'), '/tmp/gc-phase2b-queue-') || getenv('MAIL_MAILER') !== 'array') {
        throw new RuntimeException('Isolated array-mail queue fixture required.');
    }
    require dirname(__DIR__, 2).'/vendor/autoload.php';
    $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    if (Contact::exists() || ContactReceipt::exists()) {
        throw new RuntimeException('Fresh synthetic Contact module required.');
    }
    config(['queue.default' => 'database']);
    $jobs = DB::table('jobs')->count();
    $attempts = 0;
    DB::connection()->beforeExecuting(function ($sql) use (&$attempts) {
        if (str_starts_with(strtolower($sql), 'insert') && str_contains($sql, '"jobs"')) {
            $attempts++;
            throw new RuntimeException('Synthetic queue storage failure');
        }
    });
    $key = hash('sha256', 'synthetic-contact-queue-admission');
    $data = ['full_name' => 'Synthetic queued Contact', 'email' => 'queue@example.test', 'phone' => '0000', 'subject' => 'Synthetic', 'message' => 'Synthetic private content'];
    $receipt = Rbac::mutate(fn () => app(ContactSubmissions::class)->accept($key, $data));
    if ($attempts !== 1 || Contact::count() !== 1 || Notification::whereIn('type', ['contact', 'quote'])->count() !== 1 || $receipt->fresh()->mail_status !== 'pending' || $receipt->fresh()->dispatch_failures !== 1 || DB::table('jobs')->count() !== $jobs) {
        throw new RuntimeException('Committed acceptance was not preserved independently of queue storage.');
    }
    $replay = app(ContactSubmissions::class)->accept($key, $data);
    if ($replay->reference !== $receipt->reference || Contact::count() !== 1 || ContactReceipt::count() !== 1 || $receipt->fresh()->dispatch_failures !== 2) {
        throw new RuntimeException('Queue-failed replay duplicated or lost acceptance.');
    }
    echo "PASS: real encrypted queue admission fails after commit; acceptance, notification and receipt survive and replay remains idempotent.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'CONTACT_QUEUE_FAILURE '.get_class($e)."\n");
    exit(1);
}
