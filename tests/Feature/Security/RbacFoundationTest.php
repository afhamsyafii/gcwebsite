<?php

use App\Http\Middleware\CmsPermission;
use App\Models\Contact;
use App\Models\Notification;
use App\Models\Role;
use App\Models\User;
use App\Security\Rbac;
use App\Services\RbacAdministration;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;

function rbacRoot(): User
{
    $user = securityAdmin();
    Artisan::call('rbac:super-admin', ['user' => $user->id, '--reviewed' => true]);

    return $user->fresh();
}
function rbacMember(User $actor, string $role): User
{
    $member = User::factory()->create();
    app(RbacAdministration::class)->assign($actor, $member, ['roles' => [Role::findByName($role)->id], 'cms_access' => true, 'is_active' => true]);

    return $member->fresh();
}

it('installs defaults without promoting or assigning existing accounts', function () {
    $user = User::factory()->create();
    $nonce = $user->auth_version;
    $this->artisan('rbac:install')->assertSuccessful();
    $this->artisan('rbac:install')->assertSuccessful();
    expect(Role::count())->toBe(5);
    expect($user->fresh()->roles)->toHaveCount(0);
    expect($user->fresh()->is_admin)->toBeFalse();
    expect($user->fresh()->auth_version)->toBe($nonce);
    $this->artisan('rbac:super-admin', ['user' => $user->id])->assertExitCode(1);
});

it('keeps legacy access but never grants newly managed accounts legacy fallback', function () {
    $legacy = securityAdmin();
    $root = rbacRoot();
    $this->actingAs($legacy)->get('/admin/users')->assertOk();
    $this->get('/admin/access/roles')->assertForbidden();
    $viewer = rbacMember($root, 'Viewer');
    $this->actingAs($viewer)->get('/admin/pages')->assertOk();
    $this->post('/admin/pages', ['page_name' => 'Escalation'])->assertForbidden();
    $this->get('/admin/users')->assertForbidden();
    $this->actingAs($root);
    $this->artisan('rbac:enforce', ['--reviewed' => true])->assertSuccessful();
    $this->actingAs($legacy->fresh())->get('/admin/users')->assertForbidden();
});

it('rejects guests ordinary users and incomplete privileged combinations', function () {
    $this->get('/admin/access/roles')->assertRedirect('/login');
    $this->actingAs(User::factory()->create())->get('/admin/access/roles')->assertForbidden();
    $root = rbacRoot();
    $member = rbacMember($root, 'Administrator');
    $this->actingAs($member)->get('/admin/access/roles')->assertForbidden();
    $member->forceFill(['is_admin' => false])->save();
    $this->actingAs($member->fresh())->get('/admin/users')->assertForbidden();
});

it('allows role creation editing matrix and authorized assignment', function () {
    $root = rbacRoot();
    $member = User::factory()->create();
    $this->actingAs($root)->get('/admin/access/roles')->assertOk()->assertSee('Super Admin');
    $this->get('/admin/access/roles/create')->assertOk()->assertSee('Permission Matrix');
    $this->post('/admin/access/roles', ['name' => 'Page Reviewer', 'description' => 'Read only pages', 'permissions' => ['pages.view', 'dashboard.view']])->assertRedirect();
    $role = Role::findByName('Page Reviewer');
    $this->put('/admin/access/users/'.$member->id.'/roles', ['roles' => [$role->id], 'cms_access' => 1, 'is_active' => 1])->assertRedirect();
    expect($member->fresh()->is_admin)->toBeTrue();
    expect($member->fresh()->rbac_managed)->toBeTrue();
    $this->get('/admin/access/audit')->assertOk()->assertSee('user.roles');
    $this->actingAs($member->fresh())->get('/admin/pages')->assertOk();
    $this->get('/admin/company-setting')->assertForbidden();
});

it('revokes sessions when a role loses permissions without trusting the permission cache', function () {
    $root = rbacRoot();
    $member = rbacMember($root, 'Editor');
    $old = $member->auth_version;
    $this->actingAs($member)->get('/admin/pages')->assertOk();
    $role = Role::findByName('Editor');
    app(RbacAdministration::class)->role($root, $role, ['name' => 'Editor', 'description' => 'Reduced', 'permissions' => ['dashboard.view']]);
    expect($member->fresh()->auth_version)->not->toBe($old);
    $this->get('/admin/pages')->assertRedirect('/login');
    $this->actingAs($member->fresh())->get('/admin/pages')->assertForbidden();
});

it('cannot assign Super Admin or modify own assignment through HTTP', function () {
    $root = rbacRoot();
    $member = User::factory()->create();
    $rootRole = Role::findByName('Super Admin');
    $this->actingAs($root)->put('/admin/access/users/'.$member->id.'/roles', ['roles' => [$rootRole->id], 'cms_access' => 1, 'is_active' => 1])->assertForbidden();
    $this->put('/admin/access/users/'.$root->id.'/roles', ['roles' => [], 'cms_access' => 0, 'is_active' => 0])->assertForbidden();
    expect($member->fresh()->roles)->toHaveCount(0);
    expect(Rbac::activeSupers())->toBe(1);
});

it('prevents delegated privilege escalation and changes to higher privileged accounts', function () {
    $root = rbacRoot();
    $role = app(RbacAdministration::class)->role($root, null, ['name' => 'Delegated', 'permissions' => ['dashboard.view', 'roles.view', 'roles.manage', 'permissions.manage', 'users.view', 'users.update', 'pages.view']]);
    $member = User::factory()->create();
    app(RbacAdministration::class)->assign($root, $member, ['roles' => [$role->id], 'cms_access' => 1, 'is_active' => 1]);
    $this->actingAs($member->fresh())->post('/admin/access/roles', ['name' => 'Escalation', 'permissions' => ['settings.update']])->assertForbidden();
    $this->patch('/admin/users/'.$root->id, ['name' => 'Takeover', 'email' => 'takeover@example.test'])->assertForbidden();
    $adminRole = Role::findByName('Administrator');
    $target = User::factory()->create();
    $this->put('/admin/access/users/'.$target->id.'/roles', ['roles' => [$adminRole->id], 'cms_access' => 1, 'is_active' => 1])->assertForbidden();
    $this->put('/admin/access/roles/'.$role->id, ['name' => 'Delegated', 'permissions' => ['dashboard.view']])->assertForbidden();
});

it('protects the last active Super Admin against deactivation deletion and CLI revocation', function () {
    $root = rbacRoot();
    foreach (['is_active', 'is_admin'] as $attribute) {
        try {
            $root->fresh()->forceFill([$attribute => false])->save();
            $this->fail('Last Super Admin changed');
        } catch (ValidationException $e) {
        }
        expect(Rbac::activeSupers())->toBe(1);
    }
    try {
        $root->fresh()->delete();
        $this->fail('Last Super Admin deleted');
    } catch (ValidationException $e) {
    }
    try {
        Artisan::call('rbac:super-admin', ['user' => $root->id, '--reviewed' => true, '--revoke' => true]);
        $this->fail('Last Super Admin revoked');
    } catch (ValidationException $e) {
    }
    expect(Rbac::activeSupers())->toBe(1);
    $second = rbacRoot();
    $this->artisan('rbac:super-admin', ['user' => $root->id, '--reviewed' => true, '--revoke' => true])->assertSuccessful();
    expect(Rbac::activeSupers())->toBe(1);
    expect($second->fresh()->is_admin)->toBeTrue();
});

it('cannot remove or grant Super Admin through package APIs outside trusted bootstrap', function () {
    $root = rbacRoot();
    $ordinary = User::factory()->create();
    try {
        $ordinary->assignRole('Super Admin');
        $this->fail('Untrusted root assignment');
    } catch (ValidationException $e) {
    }
    try {
        $root->removeRole('Super Admin');
        $this->fail('Untrusted root removal');
    } catch (ValidationException $e) {
    }
    expect(Rbac::activeSupers())->toBe(1);
    expect($ordinary->fresh()->roles)->toHaveCount(0);
});

it('does not expose privileged account changes through profile or general user management', function () {
    $root = rbacRoot();
    $member = rbacMember($root, 'Administrator');
    $this->actingAs($member)->patchJson('/profile', ['name' => $member->name, 'email' => $member->email, 'roles' => ['Super Admin']])->assertUnprocessable();
    $this->postJson('/admin/users', ['name' => 'New', 'email' => 'new@example.test', 'password' => 'test-password', 'roles' => ['Super Admin']])->assertUnprocessable();
    $this->get('/register')->assertNotFound();
});

it('enforces publish separately and does not leak contact or applicant identities via dashboard', function () {
    $root = rbacRoot();
    $author = rbacMember($root, 'Author');
    Contact::create(['full_name' => 'Private contact identity', 'email' => 'private@example.test', 'phone' => '0', 'subject' => 'Private', 'message' => 'Secret']);
    $this->actingAs($author)->post('/admin/pages', ['page_name' => 'Draft', 'slug' => 'draft', 'page_content' => '<p>draft</p>', 'is_active' => 0])->assertRedirect();
    $this->post('/admin/pages', ['page_name' => 'Published', 'is_active' => 1])->assertForbidden();
    $this->get('/dashboard')->assertOk()->assertDontSee('Private contact identity');
});

it('covers every CMS route with a catalog requirement or dedicated gate', function () {
    foreach (app('router')->getRoutes() as $route) {
        $uri = $route->uri();
        if (! (str_starts_with($uri, 'admin') || $uri === 'dashboard' || str_starts_with($uri, 'notifications'))) {
            continue;
        }
        expect($route->gatherMiddleware())->toContain('auth', 'can:admin', CmsPermission::class);
        if (str_starts_with($uri, 'admin/access/')) {
            expect(collect($route->gatherMiddleware())->contains(fn ($m) => str_starts_with($m, 'can:') && $m !== 'can:admin'))->toBeTrue();
        } else {
            expect(CmsPermission::requirement($route))->not->toBeNull();
        }
    }
});

it('supports a fail-closed rollback without deleting roles users or audit history', function () {
    $root = rbacRoot();
    $viewer = rbacMember($root, 'Viewer');
    $legacy = securityAdmin();
    $this->artisan('rbac:enforce', ['--reviewed' => true])->assertSuccessful();
    $count = User::count();
    $this->artisan('rbac:rollback', ['--reviewed' => true])->assertSuccessful();
    expect(User::count())->toBe($count);
    expect($viewer->fresh()->is_admin)->toBeFalse();
    expect($root->fresh()->is_admin)->toBeFalse();
    expect($legacy->fresh()->is_admin)->toBeTrue();
    expect(Role::count())->toBe(5);
    expect(DB::table('security_audit_logs')->count())->toBeGreaterThan(0);
});

it('prevents delegated user managers resetting more privileged or legacy administrators', function () {
    $root = rbacRoot();
    $senior = rbacMember($root, 'Administrator');
    $legacy = securityAdmin();
    $role = app(RbacAdministration::class)->role($root, null, ['name' => 'Limited User Manager', 'permissions' => ['users.view', 'users.update', 'users.delete', 'dashboard.view']]);
    $junior = User::factory()->create();
    app(RbacAdministration::class)->assign($root, $junior, ['roles' => [$role->id], 'cms_access' => true, 'is_active' => true]);
    $this->actingAs($junior->fresh());
    foreach ([$senior, $legacy] as $target) {
        $this->patchJson('/admin/users/'.$target->id, ['name' => $target->name, 'email' => $target->email, 'password' => 'takeover-test-password'])->assertForbidden();
        $this->get('/admin/users/'.$target->id.'/edit')->assertForbidden();
        $this->delete('/admin/users/'.$target->id)->assertForbidden();
    }
});

it('protects inactive Super Admin identities and revokes access on deactivation', function () {
    $root = rbacRoot();
    $other = rbacRoot();
    $target = rbacMember($root, 'Viewer');
    $this->actingAs($target)->get('/dashboard')->assertOk();
    app(RbacAdministration::class)->assign($root, $target, ['roles' => [Role::findByName('Viewer')->id], 'cms_access' => true, 'is_active' => false]);
    $this->get('/dashboard')->assertRedirect('/login');
    $this->post('/login', ['email' => $target->email, 'password' => 'password'])->assertSessionHasErrors('email');
    $other->forceFill(['is_active' => false])->save();
    $admin = rbacMember($root, 'Administrator');
    $this->actingAs($admin)->patchJson('/admin/users/'.$other->id, ['name' => 'Changed', 'email' => 'other@example.test'])->assertForbidden();
});

it('protects system role identity and rejects deleting assigned custom roles', function () {
    $root = rbacRoot();
    $role = Role::findByName('Administrator');
    $this->actingAs($root)->delete('/admin/access/roles/'.$role->id)->assertSessionHasErrors();
    $this->put('/admin/access/roles/'.$role->id, ['name' => 'Renamed system role', 'permissions' => []])->assertSessionHasErrors('name');
    $custom = app(RbacAdministration::class)->role($root, null, ['name' => 'Assigned custom', 'permissions' => ['pages.view']]);
    $member = User::factory()->create();
    app(RbacAdministration::class)->assign($root, $member, ['roles' => [$custom->id], 'cms_access' => true, 'is_active' => true]);
    $this->actingAs($root->fresh())->delete('/admin/access/roles/'.$custom->id)->assertSessionHasErrors();
});

it('blocks self-deleting the last Super Admin through the ordinary profile endpoint', function () {
    $root = rbacRoot();
    $this->actingAs($root)->delete('/profile', ['password' => 'password'])->assertSessionHasErrors('roles');
    expect(Rbac::activeSupers())->toBe(1);
});

it('audits permission changes without persisting authentication secrets', function () {
    $root = rbacRoot();
    $this->actingAs($root);
    $role = app(RbacAdministration::class)->role($root, null, ['name' => 'Audited', 'permissions' => ['pages.view']]);
    app(RbacAdministration::class)->role($root, $role, ['name' => 'Audited', 'permissions' => []]);
    $logs = DB::table('security_audit_logs')->pluck('changes')->join(' ');
    expect($logs)->not->toContain($root->auth_version, $root->password, $root->remember_token);
    expect(DB::table('security_audit_logs')->where('action', 'role.saved')->where('actor_id', $root->id)->exists())->toBeTrue();
});

it('enrolls package role assignments immediately and rejects unsaved pending-role bypasses', function () {
    $root = rbacRoot();
    $legacy = securityAdmin();
    expect(fn () => $legacy->assignRole('Viewer'))->toThrow(ValidationException::class);
    app(RbacAdministration::class)->assign($root, $legacy, ['roles' => [Role::findByName('Viewer')->id], 'cms_access' => true, 'is_active' => true]);
    expect($legacy->fresh()->rbac_managed)->toBeTrue();
    $this->actingAs($legacy->fresh())->get('/admin/users')->assertForbidden();
    $unsaved = new User(['name' => 'Unsaved', 'email' => 'unsaved@example.test', 'password' => 'test-password']);
    try {
        $unsaved->assignRole('Super Admin');
        $this->fail('Pending root assignment accepted');
    } catch (ValidationException $e) {
    }
    expect(User::where('email', 'unsaved@example.test')->exists())->toBeFalse();
});

it('does not let package permissions bypass the administrator latch', function () {
    $root = rbacRoot();
    $user = User::factory()->create();
    $permission = Permission::findOrCreate('admin', 'web');
    expect(fn () => $user->givePermissionTo($permission))->toThrow(ValidationException::class);
    $this->actingAs($user->fresh())->get('/admin/users')->assertForbidden();
    $this->actingAs($root)->post('/admin/access/roles', ['name' => 'Invalid permission', 'permissions' => ['admin']])->assertSessionHasErrors('permissions.0');
});

it('protects inactive higher-privilege role holders from delegated password takeover', function () {
    $root = rbacRoot();
    $senior = rbacMember($root, 'Administrator');
    $senior->forceFill(['is_active' => false])->save();
    $role = app(RbacAdministration::class)->role($root, null, ['name' => 'Limited account desk', 'permissions' => ['users.view', 'users.update']]);
    $junior = User::factory()->create();
    app(RbacAdministration::class)->assign($root, $junior, ['roles' => [$role->id], 'cms_access' => true, 'is_active' => true]);
    $this->actingAs($junior->fresh())->patchJson('/admin/users/'.$senior->id, ['name' => $senior->name, 'email' => $senior->email, 'password' => 'takeover-test-password'])->assertForbidden();
});

it('fails closed for future unmapped CMS actions', function () {
    $route = new Route('POST', 'admin/pages/bulk-publish', ['uses' => 'ExampleController@bulkPublish']);
    expect(CmsPermission::requirement($route))->toBeNull();
});

it('round trips the unused additive migration without changing existing administrator privileges', function () {
    $legacy = User::factory()->create();
    DB::table('users')->where('id', $legacy->id)->update(['is_admin' => true]); // Simulate an existing pre-RBAC row, without generating post-upgrade audit events.
    $legacy = $legacy->fresh();
    $ordinary = User::factory()->create();
    $nonce = $legacy->auth_version;
    $migration = require database_path('migrations/2026_11_16_000003_create_rbac_foundation.php');
    $migration->down();
    expect(DB::table('users')->where('id', $legacy->id)->value('is_admin'))->toBeTruthy();
    $migration->up();
    expect($legacy->fresh()->auth_version)->toBe($nonce);
    expect($legacy->fresh()->is_admin)->toBeTrue();
    expect($legacy->fresh()->rbac_managed)->toBeFalse();
    expect($ordinary->fresh()->is_admin)->toBeFalse();
    expect($ordinary->fresh()->roles)->toHaveCount(0);
});

it('refuses destructive schema rollback after RBAC enrollment or audit activity', function () {
    $root = rbacRoot();
    $migration = require database_path('migrations/2026_11_16_000003_create_rbac_foundation.php');
    expect(fn () => $migration->down())->toThrow(RuntimeException::class, 'rbac:rollback');
    $this->artisan('rbac:rollback', ['--reviewed' => true])->assertSuccessful();
    expect(fn () => $migration->down())->toThrow(RuntimeException::class, 'Preserve audit history');
    expect($root->fresh())->not->toBeNull();
});

it('revokes affected sessions for a role metadata-only change', function () {
    $root = rbacRoot();
    $viewer = rbacMember($root, 'Viewer');
    $nonce = $viewer->auth_version;
    $role = Role::findByName('Viewer');
    expect(fn () => $role->update(['description' => 'Unreviewed change']))->toThrow(ValidationException::class);
    app(RbacAdministration::class)->role($root, $role->fresh(), ['name' => 'Viewer', 'description' => 'Reviewed viewer role', 'permissions' => $role->permissions()->pluck('name')->all()]);
    expect($viewer->fresh()->auth_version)->not->toBe($nonce);
    expect(DB::table('security_audit_logs')->where('action', 'role.metadata')->exists())->toBeTrue();
});

it('scopes notification identities and read mutations to underlying module permissions', function () {
    $root = rbacRoot();
    $editor = rbacMember($root, 'Editor');
    $contact = Notification::create(['type' => 'contact', 'title' => 'Private contact notification', 'message' => 'Private contact name', 'link' => '/admin/contacts/1', 'is_read' => false]);
    $job = Notification::create(['type' => 'job', 'title' => 'Private applicant notification', 'message' => 'Private applicant name', 'link' => '/admin/applications/1', 'is_read' => false]);
    $this->actingAs($editor)->get('/dashboard')->assertOk()->assertDontSee('Private contact name')->assertDontSee('Private applicant name')->assertDontSee('Job Applicants');
    $this->get('/notifications')->assertOk()->assertDontSee('Private contact name')->assertDontSee('Private applicant name');
    $this->patch(route('notifications.read', $contact))->assertNotFound();
    $this->patch('/notifications/mark-all-read')->assertRedirect();
    expect($contact->fresh()->is_read)->toBeFalse();
    expect($job->fresh()->is_read)->toBeFalse();
    $this->actingAs($root)->get('/notifications')->assertOk()->assertSee('Private contact name')->assertSee('Private applicant name');
    $role = app(RbacAdministration::class)->role($root, null, ['name' => 'Contact Notifications', 'permissions' => ['notifications.view', 'notifications.update', 'contacts.view']]);
    $reader = User::factory()->create();
    app(RbacAdministration::class)->assign($root, $reader, ['roles' => [$role->id], 'cms_access' => true, 'is_active' => true]);
    $this->actingAs($reader->fresh())->get('/notifications')->assertOk()->assertSee('Private contact name')->assertDontSee('Private applicant name');
    $this->patch(route('notifications.read', $job))->assertNotFound();
    $this->patch('/notifications/mark-all-read')->assertRedirect();
    expect($contact->fresh()->is_read)->toBeTrue();
    expect($job->fresh()->is_read)->toBeFalse();
});
