<?php

use App\Http\Controllers\Auth\AccountSecurityController;
use App\Jobs\SendAccountMessage;
use App\Jobs\SendStaffInvitation;
use App\Models\CompanyDetails;
use App\Models\Role;
use App\Models\User;
use App\Notifications\StaffMessage;
use App\Security\Rbac;
use App\Services\StaffInvitations;
use App\Services\StaffLifecycle;
use App\Services\StaffMail;
use App\Services\UserAccounts;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

// No test-transaction wrapper: queue admission genuinely runs after a DB commit.
$localMysql = getenv('DB_CONNECTION') === 'mysql' && getenv('DB_HOST') === '127.0.0.1' && str_starts_with((string) getenv('DB_DATABASE'), 'gc_rbac_');
$localSqlite = getenv('DB_CONNECTION') === 'sqlite' && str_starts_with((string) getenv('DB_DATABASE'), '/tmp/gc-phase2b-queue-');
if (getenv('APP_ENV') !== 'testing' || getenv('MAIL_MAILER') !== 'array' || ! ($localMysql || $localSqlite)) {
    throw new RuntimeException('Isolated testing database and in-memory mail required.');
}
require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
function admissionVerify(bool $ok, string $message): void
{
    if (! $ok) {
        throw new RuntimeException($message);
    }
}
$stage = 'setup';
try {
    admissionVerify(DB::transactionLevel() === 0, 'No wrapping transaction permitted');
    Notification::fake();
    CompanyDetails::firstOrCreate(['company_name' => 'Queue failure fixture'], ['brand_name' => 'Gold-Cheers']);
    $stage = 'root-fixture';
    $root = User::factory()->create(['email' => Str::uuid().'@admission.test']);
    $stage = 'bootstrap';
    Artisan::call('rbac:super-admin', ['user' => $root->id, '--reviewed' => true]);
    $root->refresh();
    $realQueue = app('queue');
    Queue::fake();
    $stage = 'invitation-fixture';
    $invite = app(StaffInvitations::class)->create($root, $root->auth_version, ['name' => 'Queue fixture', 'email' => Str::uuid().'@admission.test', 'role_ids' => [Role::findByName('Viewer')->id]]);
    $job = Queue::pushed(SendStaffInvitation::class, fn ($j) => $j->invitationId === $invite->id)->last();
    $token = (fn () => $this->token)->call($job);
    Queue::swap($realQueue);
    // Real DatabaseQueue, intentionally missing only the configured synthetic queue table.
    config(['queue.connections.admission-fault' => ['driver' => 'database', 'table' => 'staff_admission_missing', 'queue' => 'default', 'retry_after' => 90], 'queue.default' => 'admission-fault']);
    $send = fn () => app(Illuminate\Contracts\Http\Kernel::class)->handle(Request::create('/staff/invitations/'.$invite->uuid, 'POST', ['invitation_token' => $token, 'email' => $invite->email, 'password' => 'synthetic-admission-password', 'password_confirmation' => 'synthetic-admission-password'], [], [], ['HTTP_ACCEPT' => 'application/json']));
    $before = User::count();
    $stage = 'activation';
    $response = $send();
    admissionVerify($response->getStatusCode() === 200, 'Committed activation did not return success');
    $user = User::where('email', $invite->email)->firstOrFail();
    admissionVerify($user->is_active && $user->hasRole('Viewer') && $invite->fresh()->accepted_at !== null, 'Activation state lost');
    admissionVerify(DB::table('security_audit_logs')->where('action', 'invitation.accepted')->where('subject', 'user:'.$user->id)->count() === 1, 'Acceptance audit lost');
    admissionVerify(DB::table('security_audit_logs')->where('action', 'mail.queue_failed')->where('subject', 'user:'.$user->id)->count() === 1, 'Queue failure not recorded');
    admissionVerify($send()->getStatusCode() === 422 && User::count() === $before + 1, 'Repeated acceptance created an account');
    echo "PASS: real post-commit queue rejection returns HTTP 200 for committed activation; retry is 422 with one account and atomic acceptance audit\n";

    $failed = app(StaffInvitations::class)->create($root, $root->auth_version, ['name' => 'Failed delivery', 'email' => Str::uuid().'@admission.test', 'role_ids' => [Role::findByName('Viewer')->id]]);
    admissionVerify($failed->fresh()->delivery_failed_at !== null && $failed->fresh()->accepted_at === null, 'Invitation enqueue failure state inaccurate');
    app(StaffInvitations::class)->resend($root, $root->auth_version, $failed);
    admissionVerify($failed->fresh()->resend_count === 1 && $failed->fresh()->delivery_failed_at !== null, 'Resend queue failure misrepresented');
    echo "PASS: create/resend persist the intended invitation and record delivery failure without claiming acceptance\n";

    $holder = User::factory()->create(['email' => Str::uuid().'@admission.test']);
    $oldEmail = $holder->email;
    app(UserAccounts::class)->profile($holder, $holder->auth_version, ['email' => Str::uuid().'@admission.test'], null);
    $holder->refresh();
    $request = Request::create('/account/email/resend', 'POST');
    $session = new Store('admission-review', new ArraySessionHandler(120));
    $session->start();
    $session->put('auth_version', $holder->auth_version);
    $request->setLaravelSession($session);
    $request->setUserResolver(fn () => $holder);
    $verification = app(AccountSecurityController::class)->resend($request);
    admissionVerify($verification->getStatusCode() === 302 && $session->get('auth_version') === $holder->fresh()->auth_version, 'Verification retry lost success or current session');
    admissionVerify($holder->email === $oldEmail && $holder->pending_email !== null, 'Pending email mutation rolled back or replaced identity');
    app(StaffLifecycle::class)->status($root, $root->auth_version, $holder, 'suspended');
    admissionVerify(! $holder->fresh()->is_active, 'Queue failure restored suspended access');
    admissionVerify(DB::table('security_audit_logs')->where('action', 'mail.queue_failed')->where('subject', 'user:'.$holder->id)->count() === 3, 'Profile/verification/status admission failures not recorded');
    echo "PASS: email request, verification resend and suspension survive queue rejection with failure records and retained security boundaries\n";

    // Queue recovery/delayed retries use the current epoch; no token is logged.
    config(['queue.default' => 'database']);
    $current = new SendAccountMessage($user->id, 'activated', hash('sha256', $user->fresh()->auth_version));
    StaffMail::schedule($current);
    $queued = Queue::connection('database')->pop();
    admissionVerify($queued !== null, 'Recovery did not enqueue notification');
    $queued->fire();
    $queued->delete();
    Notification::assertSentTo($user, StaffMessage::class);
    Notification::fake();
    Rbac::mutate(fn () => Rbac::revoke($user));
    $current->handle();
    Notification::assertNothingSent();
    admissionVerify(User::where('email', $invite->email)->count() === 1 && $send()->getStatusCode() === 422, 'Delayed retry weakened single-use activation');
    echo "PASS: recovered queue processes encrypted notification; superseded delayed job is skipped and invitation stays single-use\n";
    // Failure records contain only identifiers and a fixed notification kind.
    $records = DB::table('security_audit_logs')->where('action', 'mail.queue_failed')->pluck('changes')->join(' ');
    admissionVerify(! str_contains($records, $token) && ! str_contains($records, $user->auth_version), 'Failure record leaked a credential');
} catch (Throwable $error) {
    // Never print queue exceptions: SQL bindings may contain encrypted credential jobs.
    fwrite(STDERR, 'FAIL: staff admission regression '.$stage.' '.class_basename($error)."\n");
    exit(1);
}
