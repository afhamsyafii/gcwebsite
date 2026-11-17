<?php

use App\Jobs\SendStaffInvitation;
use App\Models\CompanyDetails;
use App\Models\Role;
use App\Models\StaffInvitation;
use App\Models\User;
use App\Notifications\StaffMessage;
use App\Security\Rbac;
use App\Services\RbacAdministration;
use App\Services\StaffInvitations;
use App\Services\StaffLifecycle;
use App\Services\UserAccounts;
use App\Support\SecureMail;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Queue\DatabaseQueue;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    Queue::fake();
    Notification::fake();
});

function staffRoot(): User
{
    CompanyDetails::firstOrCreate(['company_name' => 'Staff fixtures'], ['brand_name' => 'Gold-Cheers']);
    $root = User::factory()->create();
    Artisan::call('rbac:super-admin', ['user' => $root->id, '--reviewed' => true]);

    return $root->fresh();
}
function staffMember(User $root, string $name = 'Viewer'): User
{
    $user = User::factory()->create();
    app(RbacAdministration::class)->assign($root, $user, ['roles' => [Role::findByName($name)->id], 'cms_access' => true, 'is_active' => true]);

    return $user->fresh();
}
function staffInvite(User $root, string $email = 'invited@staff.test'): StaffInvitation
{
    return app(StaffInvitations::class)->create($root, $root->auth_version, ['name' => 'Invited Staff', 'email' => $email, 'role_ids' => [Role::findByName('Viewer')->id]]);
}
function staffJob(StaffInvitation $invite): SendStaffInvitation
{
    return Queue::pushed(SendStaffInvitation::class, fn ($job) => $job->invitationId === $invite->id)->last();
}
function staffToken(StaffInvitation $invite): string
{
    return (fn () => $this->token)->call(staffJob($invite));
}
function staffAccept(StaffInvitation $invite, ?string $token = null)
{
    return app(StaffInvitations::class)->accept($invite, $token ?? staffToken($invite), $invite->email, 'synthetic-staff-password');
}
function staffImage(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('photo.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+j6GsAAAAASUVORK5CYII='));
}
function staffEmailUrl(User $user): string
{
    return URL::temporarySignedRoute('staff.email.verify', now()->addHour(), ['hash' => hash('sha256', $user->pending_email), 'version' => hash('sha256', $user->auth_version)]);
}

it('denies ordinary accounts access to all staff screens and administrative actions', function (string $path) {
    $root = staffRoot();
    $ordinary = User::factory()->create();
    $this->actingAs($ordinary)->getJson($path)->assertForbidden();
})->with(['/admin/users', '/admin/users/overview', '/admin/users/create', '/admin/users/1', '/admin/users/1/edit', '/admin/users/1/activity', '/admin/users/invitations']);

it('provides existing-theme staff screens and bounded search filters sorting and pagination', function () {
    $root = staffRoot();
    $viewer = staffMember($root);
    $viewer->update(['name' => 'Find This Staff']);
    $this->actingAs($root)->get('/admin/users?q=Find+This&role='.Role::findByName('Viewer')->id.'&verified=yes&sort=name&direction=desc')->assertOk()->assertSee('Find This Staff')->assertDontSee($root->email);
    foreach (['/admin/users/overview', '/admin/users/create', '/admin/users/'.$viewer->id, '/admin/users/'.$viewer->id.'/edit', '/admin/users/'.$viewer->id.'/activity', '/admin/users/invitations', '/account/security'] as $path) {
        $this->get($path)->assertOk();
    }
    $this->getJson('/admin/users?sort=unsupported')->assertUnprocessable();
});

it('creates staff details with permitted roles while preserving the existing JSON contract', function () {
    $root = staffRoot();
    $response = $this->actingAs($root)->postJson('/admin/users', ['name' => 'New Staff', 'email' => 'new@staff.test', 'phone' => '+60 12345678', 'password' => 'synthetic-staff-password', 'role_ids' => [Role::findByName('Viewer')->id]])->assertOk();
    $user = User::where('email', 'new@staff.test')->firstOrFail();
    expect($user->phone)->toBe('+60 12345678');
    expect($user->is_admin)->toBeTrue();
    expect($user->rbac_managed)->toBeTrue();
    expect($user->roles->pluck('name')->all())->toBe(['Viewer']);
    $response->assertJsonMissingPath('user.password')->assertJsonMissingPath('user.auth_version');
});

it('rolls back provisioning when role assignment exceeds the operator authority', function (string $kind) {
    $root = staffRoot();
    $actor = $kind === 'super-role' ? $root : staffMember($root, 'Administrator');
    $role = Role::findByName($kind === 'super-role' ? 'Super Admin' : 'Editor');
    $this->actingAs($actor)->postJson('/admin/users', ['name' => 'Forbidden', 'email' => 'forbidden@staff.test', 'password' => 'synthetic-staff-password', 'role_ids' => [$role->id]])->assertForbidden();
    expect(User::where('email', 'forbidden@staff.test')->exists())->toBeFalse();
})->with(['super-role', 'delegation']);

it('revokes sessions on suspension and supports explicit reactivation without new role grants', function (string $state) {
    $root = staffRoot();
    $target = staffMember($root);
    $old = $target->auth_version;
    $roles = $target->roles->pluck('id')->all();
    $this->actingAs($root)->patch('/admin/users/'.$target->id.'/status', ['status' => $state])->assertRedirect();
    expect($target->fresh()->is_active)->toBeFalse();
    expect($target->fresh()->auth_version)->not->toBe($old);
    Auth::logout();
    $this->post('/login', ['email' => $target->email, 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();
    $this->actingAs($root)->patch('/admin/users/'.$target->id.'/status', ['status' => 'active'])->assertRedirect();
    expect($target->fresh()->is_active)->toBeTrue();
    expect($target->fresh()->suspended_at)->toBeNull();
    expect($target->fresh()->roles->pluck('id')->all())->toBe($roles);
    $this->actingAs($target->fresh())->withSession(['auth_version' => $old])->getJson('/admin/dashboard')->assertUnauthorized();
})->with(['inactive', 'suspended']);

it('prevents self status changes and lower administrators modifying higher privilege accounts', function () {
    $root = staffRoot();
    $admin = staffMember($root, 'Administrator');
    $this->actingAs($root)->patchJson('/admin/users/'.$root->id.'/status', ['status' => 'suspended'])->assertForbidden();
    $this->actingAs($admin)->patchJson('/admin/users/'.$root->id.'/status', ['status' => 'inactive'])->assertForbidden();
    expect($root->fresh()->is_active)->toBeTrue();
    expect(Rbac::activeSupers())->toBe(1);
});

it('prevents role assignment from silently clearing suspension', function () {
    $root = staffRoot();
    $target = staffMember($root);
    app(StaffLifecycle::class)->status($root, $root->auth_version, $target, 'suspended');
    expect(fn () => app(RbacAdministration::class)->assign($root, $target->fresh(), ['roles' => [Role::findByName('Viewer')->id], 'cms_access' => true, 'is_active' => true]))->toThrow(ValidationException::class);
    expect($target->fresh()->suspended_at)->not->toBeNull();
    expect($target->fresh()->is_active)->toBeFalse();
});

it('reactivates legacy accounts without restoring broad legacy fallback', function () {
    $root = staffRoot();
    $target = User::factory()->create(['is_admin' => true, 'is_active' => false, 'rbac_managed' => false]);
    app(StaffLifecycle::class)->status($root, $root->auth_version, $target, 'active');
    expect($target->fresh()->rbac_managed)->toBeTrue();
    expect(Rbac::allows($target->fresh(), 'settings.update'))->toBeFalse();
});

it('checks profile email ownership before replacing the current address and rejects replay', function () {
    $user = User::factory()->create();
    $old = $user->email;
    $oldVersion = $user->auth_version;
    $this->actingAs($user)->patch('/profile', ['name' => 'My Name', 'email' => 'verified-new@staff.test', 'phone' => '+60 555'])->assertRedirect('/profile');
    $user->refresh();
    expect($user->email)->toBe($old);
    expect($user->pending_email)->toBe('verified-new@staff.test');
    expect($user->auth_version)->not->toBe($oldVersion);
    $url = staffEmailUrl($user);
    $this->get($url)->assertRedirect(route('account.security'));
    $user->refresh();
    expect($user->email)->toBe('verified-new@staff.test');
    expect($user->pending_email)->toBeNull();
    expect($user->email_verified_at)->not->toBeNull();
    $this->get($url)->assertForbidden();
});

it('rejects another account or a stale signed email-change link', function () {
    $user = User::factory()->create();
    app(UserAccounts::class)->profile($user, $user->auth_version, ['email' => 'first@staff.test'], null);
    $user->refresh();
    $link = staffEmailUrl($user);
    $other = User::factory()->create();
    $this->actingAs($other)->get($link)->assertForbidden();
    app(UserAccounts::class)->profile($user, $user->auth_version, ['email' => 'second@staff.test'], null);
    $this->actingAs($user->fresh())->get($link)->assertForbidden();
    expect($user->fresh()->email)->not->toBe('first@staff.test');
});

it('blocks privileged profile fields and requires current password for other-session revocation', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->patchJson('/profile', ['name' => 'Test', 'email' => $user->email, 'role_ids' => [1], 'suspended_at' => now()->toDateTimeString(), 'is_admin' => 1])->assertUnprocessable();
    $nonce = $user->auth_version;
    $this->postJson('/account/security/sessions', ['current_password' => 'incorrect'])->assertUnprocessable();
    expect($user->fresh()->auth_version)->toBe($nonce);
    $this->post('/account/security/sessions', ['current_password' => 'password'])->assertRedirect();
    $this->get('/profile')->assertOk();
    expect($user->fresh()->auth_version)->not->toBe($nonce);
    $this->withSession(['auth_version' => $nonce])->getJson('/account/security')->assertUnauthorized();
});

it('supports validated photo replacement and removal without privileged profile changes', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    $this->actingAs($user)->patch('/profile', ['name' => $user->name, 'email' => $user->email, 'profile_image' => staffImage()])->assertRedirect();
    $path = $user->fresh()->file_path;
    expect($path)->toStartWith('profile_images/');
    Storage::disk('public')->assertExists($path);
    $this->patch('/profile', ['name' => $user->name, 'email' => $user->email, 'remove_photo' => 1])->assertRedirect();
    expect($user->fresh()->file_path)->toBeNull();
    $this->patchJson('/profile', ['name' => $user->name, 'email' => $user->email, 'profile_image' => UploadedFile::fake()->create('not-image.txt', 1, 'text/plain')])->assertUnprocessable();
    $image = staffImage();
    $this->patchJson('/profile', ['name' => $user->name, 'email' => $user->email, 'profile_image' => UploadedFile::fake()->createWithContent('photo.php', file_get_contents($image->getRealPath()))])->assertUnprocessable();
});

it('stores only invitation hashes and never renders delivery tokens in administrative views', function () {
    $root = staffRoot();
    $invite = staffInvite($root);
    $token = staffToken($invite);
    expect($invite->token_hash)->toBe(hash('sha256', $token));
    expect($invite->toJson())->not->toContain($token, $invite->token_hash, $invite->issuer_version);
    expect(staffJob($invite))->toBeInstanceOf(ShouldBeEncrypted::class);
    $realQueue = new DatabaseQueue(DB::connection(), 'jobs');
    $realQueue->setContainer(app());
    $payload = (new ReflectionMethod($realQueue, 'createPayload'))->invoke($realQueue, staffJob($invite), 'default');
    expect($payload)->not->toContain($token);
    $this->actingAs($root)->get('/admin/users/invitations')->assertOk()->assertDontSee($token)->assertDontSee($invite->token_hash);
});

it('activates a single-use email-owned invitation with exactly the reviewed roles', function () {
    $root = staffRoot();
    $invite = staffInvite($root);
    $token = staffToken($invite);
    $this->get(route('staff.invitation.form', $invite))->assertOk()->assertDontSee($invite->email)->assertHeader('Cache-Control', 'no-store, private');
    $payload = ['invitation_token' => $token, 'email' => $invite->email, 'password' => 'synthetic-staff-password', 'password_confirmation' => 'synthetic-staff-password'];
    $this->postJson(route('staff.invitation.accept', $invite), $payload)->assertOk()->assertJsonPath('redirect', route('login'));
    $user = User::where('email', $invite->email)->firstOrFail();
    expect($user->is_admin)->toBeTrue();
    expect($user->rbac_managed)->toBeTrue();
    expect($user->email_verified_at)->not->toBeNull();
    expect($user->roles->pluck('name')->all())->toBe(['Viewer']);
    expect(Hash::check('synthetic-staff-password', $user->password))->toBeTrue();
    $this->postJson(route('staff.invitation.accept', $invite), $payload)->assertUnprocessable();
    expect(User::where('email', $invite->email)->count())->toBe(1);
    expect(DB::table('security_audit_logs')->where('action', 'invitation.accepted')->count())->toBe(1);
});

it('rejects expired revoked wrong-owner and invalid-token acceptance', function (string $kind) {
    $root = staffRoot();
    $invite = staffInvite($root);
    $token = staffToken($invite);
    if ($kind === 'expired') {
        Rbac::mutate(fn () => $invite->forceFill(['expires_at' => now()->subMinute()])->save());
    }
    if ($kind === 'recorded-expiry') {
        Rbac::mutate(fn () => $invite->forceFill(['expired_at' => now()])->save());
    }
    if ($kind === 'revoked') {
        app(StaffInvitations::class)->revoke($root, $root->auth_version, $invite);
    }
    $this->postJson(route('staff.invitation.accept', $invite), ['invitation_token' => $kind === 'invalid' ? str_repeat('f', 64) : $token, 'email' => $kind === 'owner' ? 'another@staff.test' : $invite->email, 'password' => 'synthetic-staff-password', 'password_confirmation' => 'synthetic-staff-password'])->assertUnprocessable();
    expect(User::where('email', $invite->email)->exists())->toBeFalse();
    expect($invite->fresh()->accepted_at)->toBeNull();
})->with(['expired', 'recorded-expiry', 'revoked', 'owner', 'invalid']);

it('rejects public role injection and keeps registration disabled', function () {
    $root = staffRoot();
    $invite = staffInvite($root);
    $this->get('/register')->assertNotFound();
    $this->postJson(route('staff.invitation.accept', $invite), ['invitation_token' => staffToken($invite), 'email' => $invite->email, 'password' => 'synthetic-staff-password', 'password_confirmation' => 'synthetic-staff-password', 'role_ids' => [Role::findByName('Super Admin')->id]])->assertUnprocessable();
    expect(User::where('email', $invite->email)->exists())->toBeFalse();
});

it('replaces tokens on resend and skips superseded mail jobs', function () {
    $root = staffRoot();
    $invite = staffInvite($root);
    $oldToken = staffToken($invite);
    $oldJob = staffJob($invite);
    app(StaffInvitations::class)->resend($root, $root->auth_version, $invite);
    expect(staffToken($invite))->not->toBe($oldToken);
    expect(fn () => staffAccept($invite, $oldToken))->toThrow(ValidationException::class);
    $oldJob->handle();
    Notification::assertNothingSent();
    staffJob($invite)->handle();
    expect($invite->fresh()->last_sent_at)->not->toBeNull();
    expect($invite->fresh()->accepted_at)->toBeNull();
});

it('invalidates pending invitations when issuer authentication or role definitions change', function (string $change) {
    $root = staffRoot();
    $invite = staffInvite($root);
    if ($change === 'issuer') {
        Rbac::mutate(fn () => Rbac::revoke($root));
    } else {
        $role = Role::findByName('Viewer');
        app(RbacAdministration::class)->role($root, $role, ['name' => 'Viewer', 'permissions' => [...$role->permissions->pluck('name')->all(), 'pages.publish']]);
    }
    expect(fn () => staffAccept($invite))->toThrow(ValidationException::class);
    expect(User::where('email', $invite->email)->exists())->toBeFalse();
})->with(['issuer', 'permissions']);

it('prevents invitation delegation beyond current authority and Super Admin invitations', function () {
    $root = staffRoot();
    $role = app(RbacAdministration::class)->role($root, null, ['name' => 'Invitation coordinator', 'permissions' => ['users.view', 'users.create', 'users.update', 'roles.manage']]);
    $actor = User::factory()->create();
    app(RbacAdministration::class)->assign($root, $actor, ['roles' => [$role->id], 'cms_access' => true, 'is_active' => true]);
    $this->actingAs($actor->fresh())->postJson('/admin/users/invitations', ['name' => 'Escalation', 'email' => 'escalation@staff.test', 'role_ids' => [Role::findByName('Editor')->id]])->assertForbidden();
    $this->actingAs($root)->postJson('/admin/users/invitations', ['name' => 'Root', 'email' => 'bad-root@staff.test', 'role_ids' => [Role::findByName('Super Admin')->id]])->assertForbidden();
    expect(StaffInvitation::count())->toBe(0);
});

it('rejects duplicate existing pending and case-normalized email identities', function (string $kind) {
    $root = staffRoot();
    $email = 'reserved@staff.test';
    if ($kind === 'account') {
        User::factory()->create(['email' => 'RESERVED@staff.test']);
    } elseif ($kind === 'pending-email') {
        User::factory()->create(['pending_email' => $email]);
    } else {
        staffInvite($root, $email);
    }
    expect(fn () => staffInvite($root, $email))->toThrow(ValidationException::class);
})->with(['account', 'pending-email', 'invitation']);

it('marks expired invitations once and retains their audit history', function () {
    $root = staffRoot();
    $invite = staffInvite($root);
    Rbac::mutate(fn () => $invite->forceFill(['expires_at' => now()->subHour()])->save());
    Artisan::call('staff:expire-invitations');
    Artisan::call('staff:expire-invitations');
    expect($invite->fresh()->expired_at)->not->toBeNull();
    expect(DB::table('security_audit_logs')->where('action', 'invitation.expired')->count())->toBe(1);
});

it('does not mark an invitation sent or accepted when its mail transport fails', function () {
    $root = staffRoot();
    $invite = staffInvite($root);
    config(['mail.default' => 'log', 'queue.default' => 'sync']);
    staffJob($invite)->handle();
    expect($invite->fresh()->last_sent_at)->toBeNull();
    expect($invite->fresh()->delivery_failed_at)->not->toBeNull();
    expect($invite->fresh()->accepted_at)->toBeNull();
    Notification::assertNothingSent();
});

it('records login activity and password reset without storing credentials', function () {
    $user = User::factory()->create();
    $this->post('/login', ['email' => $user->email, 'password' => 'incorrect-password'])->assertSessionHasErrors('email');
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/profile');
    expect($user->fresh()->last_login_at)->not->toBeNull();
    $logs = DB::table('security_audit_logs')->whereIn('action', ['auth.login_failed', 'auth.login_succeeded'])->get();
    expect($logs)->toHaveCount(2);
    $serialized = $logs->toJson();
    expect($serialized)->not->toContain('incorrect-password', $user->password, $user->auth_version);
    Auth::logout();
    $token = Password::createToken($user);
    $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'new-synthetic-password', 'password_confirmation' => 'new-synthetic-password'])->assertRedirect('/login');
    expect(DB::table('security_audit_logs')->where('action', 'auth.password_reset')->exists())->toBeTrue();
    expect(DB::table('security_audit_logs')->get()->toJson())->not->toContain($token);
});

it('prunes only old authentication telemetry and retains security mutation records', function () {
    $root = staffRoot();
    foreach (['auth.login_failed', 'role.saved'] as $action) {
        DB::table('security_audit_logs')->insert(['actor_id' => $root->id, 'subject' => 'retention-test', 'action' => $action, 'changes' => '{}', 'created_at' => now()->subDays(100)]);
    }
    Artisan::call('security:prune-auth-activity', ['--days' => 90]);
    expect(DB::table('security_audit_logs')->where('subject', 'retention-test')->pluck('action')->all())->toBe(['role.saved']);
    expect(Artisan::call('security:prune-auth-activity', ['--days' => 1]))->toBe(1);
});

it('rolls back invitation creation or acceptance when its required audit fails', function (string $operation) {
    $root = staffRoot();
    $invite = $operation === 'accept' ? staffInvite($root) : null;
    $before = User::count();
    $action = $operation === 'accept' ? 'invitation.accepted' : 'invitation.created';
    DB::unprepared("CREATE TRIGGER staff_audit_failure BEFORE INSERT ON security_audit_logs WHEN NEW.action = '$action' BEGIN SELECT RAISE(ABORT, 'synthetic audit failure'); END");
    try {
        expect(fn () => $operation === 'accept' ? staffAccept($invite) : staffInvite($root))->toThrow(QueryException::class);
    } finally {
        DB::unprepared('DROP TRIGGER staff_audit_failure');
    }
    expect(User::count())->toBe($before);
    if ($invite) {
        expect($invite->fresh()->accepted_at)->toBeNull();
        expect(User::where('email', $invite->email)->exists())->toBeFalse();
    } else {
        expect(StaffInvitation::count())->toBe(0);
    }
})->with(['create', 'accept']);

it('requires a fresh issuer epoch when an invitation request resumes', function () {
    $root = staffRoot();
    $snapshot = clone $root;
    Rbac::mutate(fn () => Rbac::revoke($root));
    expect(fn () => staffInvite($snapshot))->toThrow(AuthenticationException::class);
    expect(StaffInvitation::count())->toBe(0);
});

it('does not retain authenticated access or login metadata when required login auditing fails', function () {
    $user = User::factory()->create();
    DB::unprepared("CREATE TRIGGER staff_login_audit_failure BEFORE INSERT ON security_audit_logs WHEN NEW.action = 'auth.login_succeeded' BEGIN SELECT RAISE(ABORT, 'synthetic audit failure'); END");
    try {
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertServerError();
        $this->assertGuest();
        expect($user->fresh()->last_login_at)->toBeNull();
    } finally {
        DB::unprepared('DROP TRIGGER staff_login_audit_failure');
    }
});

it('keeps the last root invariant and refuses destructive staff schema rollback after use', function () {
    $root = staffRoot();
    expect(fn () => $root->forceFill(['is_active' => false])->save())->toThrow(ValidationException::class);
    expect($root->fresh()->is_active)->toBeTrue();
    staffInvite($root->fresh());
    $migration = require database_path('migrations/2026_11_17_100000_extend_staff_management.php');
    expect(fn () => $migration->down())->toThrow(RuntimeException::class);
    expect(StaffInvitation::count())->toBe(1);
});

it('lets manually created unverified staff verify their current address without granting roles', function () {
    $user = User::factory()->unverified()->create();
    $email = $user->email;
    $this->actingAs($user)->post('/account/email/resend')->assertRedirect();
    $this->get('/account/security')->assertOk();
    $user->refresh();
    expect($user->pending_email)->toBe($email);
    $this->get(staffEmailUrl($user))->assertRedirect(route('account.security'));
    expect($user->fresh()->email_verified_at)->not->toBeNull();
    expect($user->fresh()->email)->toBe($email);
    expect($user->fresh()->is_admin)->toBeFalse();
    expect($user->fresh()->roles()->count())->toBe(0);
});

it('pins credential mail to configured application origin instead of request host', function () {
    $root = staffRoot();
    $invite = staffInvite($root);
    URL::route('login'); // Warm the generator before simulating an untrusted origin.
    URL::forceRootUrl('http://untrusted.invalid');
    staffJob($invite)->handle();
    Notification::assertSentOnDemand(StaffMessage::class, function ($message, $channels, $notifiable) {
        return str_starts_with($message->toMail($notifiable)->actionUrl, rtrim(config('app.url'), '/').'/');
    });
    config(['app.url' => 'http://unsafe.invalid']);
    $this->app->instance('env', 'production');
    expect(fn () => SecureMail::urls())->toThrow(RuntimeException::class);
});

it('renders a safe fallback instead of requesting unsafe legacy avatar paths', function (string $path) {
    $user = User::factory()->make(['file_path' => $path]);
    $html = Blade::render('<x-staff-avatar :user="$user"/>', ['user' => $user]);
    expect(str_contains($html, '<img'))->toBeFalse();
})->with(['profile_images/legacy.php', 'profile_images/legacy.php.png', 'profile_images/../photo.png', 'https://untrusted.invalid/photo.png']);
