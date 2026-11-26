<?php

use App\Http\Middleware\CmsPermission;
use App\Models\Accomplishment;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Security\Rbac;
use App\Services\RbacAdministration;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

function accomplishmentOwner(): User
{
    $owner = User::factory()->create();
    Artisan::call('rbac:super-admin', ['user' => $owner->id, '--reviewed' => true]);

    return $owner->fresh();
}

function accomplishmentMember(User $owner, array $permissions): User
{
    $role = app(RbacAdministration::class)->role($owner, null, ['name' => 'Award permissions', 'permissions' => $permissions]);
    $member = User::factory()->create();
    app(RbacAdministration::class)->assign($owner, $member, ['roles' => [$role->id], 'cms_access' => true, 'is_active' => true]);

    return $member->fresh();
}

function accomplishmentFields(array $overrides = []): array
{
    return $overrides + [
        'accomplishment_name' => 'Synthetic recognition',
        'desc' => 'Local regression fixture',
        'award_date' => '2025-01-20',
        'award_by' => 'Synthetic Institution',
        'is_active' => 1,
        'sort_order' => 3,
    ];
}

it('installs each unique catalog permission for the web guard and keeps the reviewed accomplishment grants', function () {
    accomplishmentOwner();
    $catalog = Rbac::catalog();
    $registered = Permission::where('guard_name', 'web')->pluck('name')->all();
    expect($catalog)->toEqualCanonicalizing(array_unique($catalog));
    expect($registered)->toEqualCanonicalizing($catalog);

    $accomplishments = ['accomplishments.view', 'accomplishments.create', 'accomplishments.update', 'accomplishments.delete'];
    $module = fn (string $permission) => str_starts_with($permission, 'accomplishments.');
    expect(array_filter($catalog, $module))->toEqualCanonicalizing($accomplishments);
    foreach ($accomplishments as $permission) {
        expect(Gate::has($permission))->toBeTrue();
    }
    foreach (['Super Admin', 'Administrator', 'Editor', 'Author', 'Viewer'] as $role) {
        $grants = Role::findByName($role)->permissions->pluck('name')->filter($module)->all();
        expect($grants)->toEqualCanonicalizing(in_array($role, ['Author', 'Viewer'], true) ? [] : $accomplishments);
    }

    $editor = Role::findByName('Editor');
    Rbac::mutate(fn () => $editor->revokePermissionTo('accomplishments.delete'));
    $this->artisan('rbac:install')->assertSuccessful();
    expect($editor->fresh()->permissions->pluck('name'))->not->toContain('accomplishments.delete');
});

it('maps each accomplishment route to its specific admin permission', function () {
    $permissions = [
        'index' => 'view', 'show' => 'view', 'create' => 'create', 'store' => 'create',
        'edit' => 'update', 'update' => 'update', 'destroy' => 'delete',
    ];

    foreach ($permissions as $action => $permission) {
        $route = Route::getRoutes()->getByName('accomplishments.'.$action);
        expect($route->gatherMiddleware())->toContain('auth', 'can:admin', CmsPermission::class);
        expect(CmsPermission::requirement($route))->toBe('accomplishments.'.$permission);
    }
});

it('hides navigation and denies all accomplishment routes without an explicit grant even for legacy admins', function () {
    accomplishmentOwner();
    Storage::fake('public');
    $award = Accomplishment::create(accomplishmentFields(['file_path' => 'accomplishments_files/legacy.png']));
    $base = '/admin/accomplishments';
    $paths = [
        ['GET', $base], ['GET', $base.'/create'], ['POST', $base], ['GET', $base.'/'.$award->id],
        ['GET', $base.'/'.$award->id.'/edit'], ['PATCH', $base.'/'.$award->id], ['DELETE', $base.'/'.$award->id],
    ];
    foreach ($paths as [$method, $path]) {
        $this->call($method, $path)->assertRedirect('/login');
    }
    $legacy = User::factory()->create(['is_admin' => true, 'rbac_managed' => false]);
    foreach ([User::factory()->create(), $legacy] as $user) {
        $this->actingAs($user);
        foreach ($paths as [$method, $path]) {
            $this->call($method, $path)->assertForbidden();
        }
    }
    $this->get('/admin/dashboard')->assertOk()->assertDontSee('href="'.route('accomplishments.index').'"', false);
    $this->assertDatabaseHas('accomplishments', ['id' => $award->id]);
    Storage::disk('public')->assertDirectoryEmpty('accomplishments_files');
    $this->assertDatabaseMissing('security_audit_logs', ['subject' => 'accomplishment:'.$award->id]);
});

it('exposes only the granted read actions and revokes the session when the grant is removed', function () {
    $owner = accomplishmentOwner();
    $member = accomplishmentMember($owner, ['dashboard.view', 'accomplishments.view']);
    $award = Accomplishment::create(accomplishmentFields(['file_path' => 'accomplishments_files/legacy.png']));
    $base = '/admin/accomplishments';
    $this->actingAs($member)->get($base)->assertOk()
        ->assertSee($award->accomplishment_name)->assertSee('href="'.route('accomplishments.index').'"', false)
        ->assertDontSee('Add accomplishment')->assertDontSee('Edit accomplishment')->assertDontSee('Delete accomplishment');
    $this->get($base.'/create')->assertForbidden();
    $this->post($base)->assertForbidden();
    $this->get($base.'/'.$award->id.'/edit')->assertForbidden();
    $this->patch($base.'/'.$award->id)->assertForbidden();
    $this->delete($base.'/'.$award->id)->assertForbidden();

    $role = $member->roles()->sole();
    app(RbacAdministration::class)->role($owner, $role, ['name' => $role->name, 'permissions' => ['dashboard.view']]);
    $this->get($base)->assertRedirect('/login');
    $this->actingAs($member->fresh())->get($base)->assertForbidden();
});

it('allows reviewed CRUD and audits successful mutations with the acting member', function () {
    Storage::fake('public');
    $member = accomplishmentMember(accomplishmentOwner(), ['accomplishments.view', 'accomplishments.create', 'accomplishments.update', 'accomplishments.delete']);
    $base = '/admin/accomplishments';
    $this->actingAs($member)->get($base.'/create')->assertOk();
    $image = fn () => UploadedFile::fake()->image('recognition.png');
    $this->post($base, accomplishmentFields(['file_path' => $image()]))->assertRedirect($base);
    $award = Accomplishment::sole();
    Storage::disk('public')->assertExists($award->file_path);
    $this->get($base.'/'.$award->id.'/edit')->assertOk();
    $this->patch($base.'/'.$award->id, accomplishmentFields(['accomplishment_name' => 'Revised recognition']))->assertRedirect($base);
    expect($award->refresh()->accomplishment_name)->toBe('Revised recognition');
    Storage::disk('public')->assertExists($award->file_path);
    $this->delete($base.'/'.$award->id)->assertRedirect($base);
    $this->assertModelMissing($award);
    foreach (['created', 'updated', 'deleted'] as $action) {
        $this->assertDatabaseHas('security_audit_logs', [
            'actor_id' => $member->id, 'action' => 'accomplishment.'.$action, 'subject' => 'accomplishment:'.$award->id,
        ]);
    }
});

it('accepts only raster images for new accomplishment uploads', function () {
    Storage::fake('public');
    $this->actingAs(accomplishmentOwner())->post('/admin/accomplishments', accomplishmentFields([
        'file_path' => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"/>'),
    ]))->assertSessionHasErrors('file_path');
    $this->assertDatabaseEmpty('accomplishments');
    Storage::disk('public')->assertDirectoryEmpty('accomplishments_files');
});
