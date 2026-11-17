<?php

use App\Models\CompanyDetails;
use App\Models\Insight;
use App\Models\InsightCategory;
use App\Models\Page;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Security\Rbac;
use App\Services\RbacAdministration;
use App\Services\UserAccounts;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Events\Validated;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

function remediationRoot(): User
{
    CompanyDetails::firstOrCreate(['company_name' => 'Remediation fixture'], ['brand_name' => 'Gold-Cheers']);
    $user = User::factory()->create();
    Artisan::call('rbac:super-admin', ['user' => $user->id, '--reviewed' => true]);

    return $user->fresh();
}

function remediationMember(User $root, array $names): User
{
    $user = User::factory()->create();
    app(RbacAdministration::class)->assign($root, $user, ['roles' => Role::whereIn('name', $names)->pluck('id')->all(), 'cms_access' => true, 'is_active' => true]);

    return $user->fresh();
}

function interleaveAccountValidation(callable $operation): Closure
{
    $done = false;
    DB::listen(function (QueryExecuted $event) use (&$done, $operation) {
        if (! $done && str_contains($event->sql, 'count(*) as aggregate') && preg_match('/from ["`]users["`] where ["`]email["`] =/', $event->sql)) {
            $done = true;
            $operation();
        }
    });

    return function () use (&$done) {
        return $done;
    };
}

it('rejects account updates when the target is promoted after initial authorization', function () {
    $root = remediationRoot();
    $actor = remediationMember($root, ['Administrator']);
    $target = User::factory()->create();
    $ran = interleaveAccountValidation(fn () => Artisan::call('rbac:super-admin', ['user' => $target->id, '--reviewed' => true]));
    $this->actingAs($actor)->patchJson('/admin/users/'.$target->id, ['name' => 'Should not persist', 'email' => $target->email, 'password' => 'superseded-test-password'])->assertForbidden();
    expect($ran())->toBeTrue();
    expect(Rbac::isSuper($target->fresh()))->toBeTrue();
    expect($target->fresh()->name)->toBe($target->name);
    expect(Hash::check('password', $target->fresh()->password))->toBeTrue();
});

it('revalidates the acting authentication version after an interleaved revocation', function () {
    $root = remediationRoot();
    $actor = remediationMember($root, ['Administrator']);
    $target = User::factory()->create();
    $ran = interleaveAccountValidation(fn () => Rbac::revoke($actor->fresh()));
    $this->actingAs($actor)->patchJson('/admin/users/'.$target->id, ['name' => 'Should not persist', 'email' => $target->email, 'password' => 'superseded-test-password'])->assertUnauthorized();
    expect($ran())->toBeTrue();
    expect($target->fresh()->name)->toBe($target->name);
    expect(Hash::check('password', $target->fresh()->password))->toBeTrue();
});

it('rechecks account deletion after the target becomes a higher privilege account', function () {
    $root = remediationRoot();
    $actor = remediationMember($root, ['Administrator']);
    $target = User::factory()->create();
    $ran = false;
    Gate::after(function ($user, $ability, $result, $arguments) use ($target, &$ran) {
        if (! $ran && $ability === 'delete' && $result === true && ($arguments[0]->id ?? null) === $target->id) {
            $ran = true;
            Artisan::call('rbac:super-admin', ['user' => $target->id, '--reviewed' => true]);
        }
    });
    $this->actingAs($actor)->delete('/admin/users/'.$target->id)->assertForbidden();
    expect($ran)->toBeTrue();
    expect(Rbac::isSuper($target->fresh()))->toBeTrue();
    expect(DB::table('security_audit_logs')->where('action', 'user.deleted')->where('subject', 'user:'.$target->id)->exists())->toBeFalse();
});

it('does not store an avatar or update data when the acting version is superseded', function () {
    $root = remediationRoot();
    $actor = remediationMember($root, ['Administrator']);
    $target = User::factory()->create();
    Storage::fake('public');
    Rbac::revoke($actor->fresh());
    expect(fn () => app(UserAccounts::class)->update($actor, $target, $actor->auth_version, ['name' => 'Rejected'], UploadedFile::fake()->create('new.png', 1, 'image/png')))->toThrow(AuthenticationException::class);
    expect(Storage::disk('public')->allFiles())->toBe([]);
    expect($target->fresh()->name)->toBe($target->name);
});

it('does not bind a new nonce to credentials validated before recovery', function (bool $rehash) {
    $root = remediationRoot();
    $token = Password::createToken($root);
    $oldNonce = $root->auth_version;
    if ($rehash) {
        config(['hashing.bcrypt.rounds' => 5]);
        Hash::driver()->setRounds(5);
        expect(Hash::needsRehash($root->password))->toBeTrue();
    }
    $reset = false;
    Event::listen(Validated::class, function ($event) use ($root, $token, &$reset) {
        if (! $reset && $event->user->id === $root->id) {
            $reset = true;
            expect(Password::reset(['email' => $root->email, 'token' => $token, 'password' => 'recovery-test-password', 'password_confirmation' => 'recovery-test-password'], function (User $user) {
                $user->forceFill(['password' => Hash::make('recovery-test-password')])->save();
            }))->toBe(Password::PASSWORD_RESET);
        }
    });
    $response = $this->post('/login', ['email' => $root->email, 'password' => 'password']);
    expect($reset)->toBeTrue();
    expect($response->headers->get('Location'))->not->toContain('/dashboard');
    expect($root->fresh()->auth_version)->not->toBe($oldNonce);
    expect(Hash::check('recovery-test-password', $root->fresh()->password))->toBeTrue();
    $this->get('/admin/access/roles')->assertRedirect('/login');
    Auth::forgetGuards();
    session()->flush();
    $this->post('/login', ['email' => $root->email, 'password' => 'recovery-test-password'])->assertRedirect('/dashboard');
    $this->get('/admin/access/roles')->assertOk();
})->with([false, true]);

it('rejects a remembered login whose token snapshot was superseded during validation', function () {
    $root = remediationRoot();
    $this->post('/login', ['email' => $root->email, 'password' => 'password', 'remember' => true])->assertRedirect();
    $root->refresh();
    $recaller = Auth::guard('web')->getRecallerName();
    $cookie = $root->id.'|'.$root->remember_token.'|'.$root->getAuthPassword();
    Auth::forgetGuards();
    session()->flush();
    $revoked = false;
    DB::listen(function (QueryExecuted $event) use ($root, &$revoked) {
        if (! $revoked && preg_match('/select \\* from ["`]users["`] where ["`]id["`] =/', $event->sql)) {
            $revoked = true;
            $root->fresh()->forceFill(['password' => Hash::make('new-remember-recovery-password')])->save();
        }
    });
    $this->withCookie($recaller, $cookie)->get('/admin/access/roles')->assertRedirect('/login');
    expect($revoked)->toBeTrue();
});

it('denies CMS access on missing or corrupt enforcement state without restoring legacy access', function (string $fault) {
    $root = remediationRoot();
    $legacy = User::factory()->create();
    $legacy->forceFill(['is_admin' => true])->save();
    Artisan::call('rbac:enforce', ['--reviewed' => true]);
    match ($fault) {
        'missing' => DB::table('rbac_state')->delete(),
        'extra' => DB::table('rbac_state')->insert(['id' => 2, 'enforced' => false, 'bootstrapped' => false]),
        'malformed' => DB::table('rbac_state')->where('id', 1)->update(['enforced' => 2]),
        'inconsistent' => DB::table('rbac_state')->where('id', 1)->update(['bootstrapped' => false]),
        'unexpected-root' => DB::table('rbac_state')->where('id', 1)->update(['enforced' => false, 'bootstrapped' => false]),
    };
    $this->actingAs($legacy->fresh())->get('/admin/users')->assertForbidden();
    $this->actingAs($root->fresh())->get('/admin/access/roles')->assertForbidden();
    expect(Rbac::allows($legacy->fresh(), 'settings.update'))->toBeFalse();
})->with(['missing', 'extra', 'malformed', 'inconsistent', 'unexpected-root']);

it('blocks relationship and inverse package writes without changing privileges sessions or audit state', function () {
    $root = remediationRoot();
    $viewer = remediationMember($root, ['Viewer']);
    $role = Role::findByName('Viewer');
    $permission = Permission::findByName('settings.update');
    $nonce = $viewer->auth_version;
    $logs = DB::table('security_audit_logs')->count();
    foreach ([
        fn () => $viewer->roles()->attach(Role::findByName('Super Admin')->id),
        fn () => $root->roles()->detach(),
        fn () => $viewer->roles()->sync([]),
        fn () => $role->permissions()->attach($permission->id),
        fn () => $role->users()->detach(),
        fn () => $permission->roles()->attach($role->id),
        fn () => $permission->assignRole($role),
        fn () => $permission->syncRoles($role),
        fn () => $permission->removeRole($role),
        fn () => $role->givePermissionTo($permission),
        fn () => $role->delete(),
        fn () => $permission->delete(),
    ] as $operation) {
        expect($operation)->toThrow(ValidationException::class);
    }
    expect(Rbac::activeSupers())->toBe(1);
    expect(Rbac::allows($viewer->fresh(), 'settings.update'))->toBeFalse();
    expect($viewer->fresh()->auth_version)->toBe($nonce);
    expect(DB::table('security_audit_logs')->count())->toBe($logs);
});

it('audits deletion with removed memberships and no authentication secrets', function () {
    $root = remediationRoot();
    $target = remediationMember($root, ['Editor']);
    $this->actingAs($root)->delete('/admin/users/'.$target->id)->assertRedirect('/admin/users');
    $entry = DB::table('security_audit_logs')->where('action', 'user.deleted')->where('subject', 'user:'.$target->id)->first();
    expect($entry->actor_id)->toBe($root->id);
    expect($entry->changes)->toContain('Editor')->not->toContain($target->password, $target->auth_version);
    expect(DB::table('model_has_roles')->where('model_id', $target->id)->exists())->toBeFalse();
});

it('keeps users memberships and audit state intact when deletion auditing fails', function () {
    $root = remediationRoot();
    $target = remediationMember($root, ['Editor']);
    $auditCount = DB::table('security_audit_logs')->count();
    DB::statement("CREATE TRIGGER deny_remediation_audit BEFORE INSERT ON security_audit_logs BEGIN SELECT RAISE(ABORT, 'synthetic audit failure'); END");
    try {
        $target->delete();
        $this->fail('Deletion should have failed');
    } catch (QueryException $e) {
        expect(User::find($target->id))->not->toBeNull();
        expect(User::findOrFail($target->id)->roles()->pluck('name')->all())->toBe(['Editor']);
        expect(DB::table('security_audit_logs')->count())->toBe($auditCount);
    } finally {
        DB::statement('DROP TRIGGER deny_remediation_audit');
    }
});

it('audits self deletion and preserves attribution until it commits', function () {
    $root = remediationRoot();
    $target = remediationMember($root, ['Viewer']);
    $this->actingAs($target)->delete('/profile', ['password' => 'password'])->assertRedirect('/');
    expect(DB::table('security_audit_logs')->where('action', 'user.deleted')->where('subject', 'user:'.$target->id)->value('actor_id'))->toBe($target->id);
});

it('rolls back metadata permissions and nonce changes when role auditing fails', function () {
    $root = remediationRoot();
    $viewer = remediationMember($root, ['Viewer']);
    $role = Role::findByName('Viewer');
    $nonce = $viewer->auth_version;
    DB::statement("CREATE TRIGGER deny_remediation_audit BEFORE INSERT ON security_audit_logs BEGIN SELECT RAISE(ABORT, 'synthetic audit failure'); END");
    try {
        app(RbacAdministration::class)->role($root, $role, ['name' => 'Viewer', 'description' => 'Must roll back', 'permissions' => []]);
        $this->fail('Metadata mutation should have failed');
    } catch (QueryException $e) {
        expect($role->fresh()->description)->toBeNull();
        expect($role->fresh()->permissions()->count())->toBe(5);
        expect($viewer->fresh()->auth_version)->toBe($nonce);
    } finally {
        DB::statement('DROP TRIGGER deny_remediation_audit');
    }
    expect(fn () => $role->fresh()->update(['description' => 'Unapproved']))->toThrow(ValidationException::class);
    expect($role->fresh()->description)->toBeNull();
});

it('lets Authors create drafts by default and rejects forged publication', function () {
    $root = remediationRoot();
    $author = remediationMember($root, ['Author']);
    $this->actingAs($author)->get('/admin/pages/create')->assertOk()->assertDontSee('name="is_active"', false)->assertSee('saved as a draft');
    $this->post('/admin/pages', ['page_name' => 'Author draft', 'slug' => 'author-draft', 'page_content' => '<p>Draft</p>'])->assertRedirect();
    expect((bool) Page::where('slug', 'author-draft')->firstOrFail()->is_active)->toBeFalse();
    $this->post('/admin/pages', ['page_name' => 'Forbidden', 'is_active' => 1])->assertForbidden();
    $this->get('/admin/insights/create')->assertOk()->assertDontSee('value="published"', false);
    $this->post('/admin/insights', ['status' => 'published'])->assertForbidden();
});

it('hides page write actions from Viewers and supports non-publisher draft editing', function () {
    $root = remediationRoot();
    $viewer = remediationMember($root, ['Viewer']);
    $this->actingAs($viewer)->get('/admin/pages')->assertOk()->assertDontSee('Create new');
    $role = app(RbacAdministration::class)->role($root, null, ['name' => 'Draft Editor', 'permissions' => ['pages.view', 'pages.update']]);
    app(RbacAdministration::class)->assign($root, $viewer, ['roles' => [$role->id], 'cms_access' => true, 'is_active' => true]);
    $draft = Page::create(['page_name' => 'Draft', 'slug' => 'draft', 'is_active' => false]);
    $published = Page::create(['page_name' => 'Live', 'slug' => 'live', 'is_active' => true]);
    $this->actingAs($viewer->fresh())->get('/admin/pages/'.$draft->id.'/edit')->assertOk()->assertDontSee('name="is_active"', false);
    $this->put('/admin/pages/'.$draft->id, ['page_name' => 'Updated draft'])->assertRedirect();
    $this->get('/admin/pages/'.$published->id.'/edit')->assertForbidden();
    $this->put('/admin/pages/'.$published->id, ['page_name' => 'Should not update'])->assertForbidden();
});

it('provides working authorized insight destinations for every default role', function (string $name) {
    $root = remediationRoot();
    $user = $name === 'Super Admin' ? $root : remediationMember($root, [$name]);
    $category = InsightCategory::create(['name' => 'blog']);
    $insight = Insight::create(['uuid' => Str::uuid(), 'category_id' => $category->id, 'title' => 'Published fixture', 'slug' => 'published-fixture', 'content' => '<p>Safe rich content</p>', 'status' => 'published']);
    $url = $user->can('insights.update') ? url('/admin/insights/'.$insight->id.'/edit') : route('admin.insights.read', $insight->id);
    $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee($url, false);
    $this->get($url)->assertOk()->assertSee('Published fixture');
})->with(['Viewer', 'Author', 'Editor', 'Administrator', 'Super Admin']);

it('does not expose read-only insight content to guests ordinary users or accounts lacking module permission', function () {
    $root = remediationRoot();
    $category = InsightCategory::create(['name' => 'blog']);
    $insight = Insight::create(['uuid' => Str::uuid(), 'category_id' => $category->id, 'title' => 'Private draft', 'slug' => 'private-draft', 'content' => '<p>Private</p>', 'status' => 'draft']);
    $path = route('admin.insights.read', $insight->id);
    $this->get($path)->assertRedirect('/login');
    $this->actingAs(User::factory()->create())->get($path)->assertForbidden();
    $user = User::factory()->create();
    app(RbacAdministration::class)->assign($root, $user, ['roles' => [], 'cms_access' => true, 'is_active' => true]);
    $this->actingAs($user->fresh())->get($path)->assertForbidden();
});

it('rechecks the actor before provisioning and creates only ordinary accounts', function () {
    $root = remediationRoot();
    $actor = remediationMember($root, ['Administrator']);
    $ran = interleaveAccountValidation(fn () => Rbac::revoke($actor->fresh()));
    $this->actingAs($actor)->postJson('/admin/users', ['name' => 'Rejected account', 'email' => 'rejected@fixture.test', 'password' => 'fixture-password'])->assertUnauthorized();
    expect($ran())->toBeTrue();
    expect(User::where('email', 'rejected@fixture.test')->exists())->toBeFalse();
    $this->actingAs($actor->fresh())->postJson('/admin/users', ['name' => 'Ordinary provisioned account', 'email' => 'ordinary@fixture.test', 'password' => 'fixture-password'])->assertOk();
    $created = User::where('email', 'ordinary@fixture.test')->firstOrFail();
    expect($created->is_admin)->toBeFalse();
    expect($created->rbac_managed)->toBeFalse();
    expect($created->roles()->count())->toBe(0);
    expect(DB::table('security_audit_logs')->where('action', 'user.created')->where('subject', 'user:'.$created->id)->exists())->toBeTrue();
});

it('audits reviewed legacy CLI membership changes without storing credentials', function () {
    $user = User::factory()->create();
    $this->artisan('security:admin', ['email' => $user->email])->assertSuccessful();
    expect($user->fresh()->is_admin)->toBeTrue();
    $entry = DB::table('security_audit_logs')->where('action', 'administrator.cli')->where('subject', 'user:'.$user->id)->first();
    expect($entry)->not->toBeNull();
    expect($entry->changes)->not->toContain($user->fresh()->password, $user->fresh()->auth_version);
});

it('repairs lost state only through explicit CLI demotion and reviewed bootstrap', function () {
    $root = remediationRoot();
    $legacy = User::factory()->create();
    $legacy->forceFill(['is_admin' => true])->save();
    $nonces = [$root->auth_version, $legacy->auth_version];
    $roleCount = Role::count();
    DB::table('rbac_state')->delete();
    $this->artisan('rbac:repair-state')->assertExitCode(1);
    expect(DB::table('rbac_state')->count())->toBe(0);
    $this->artisan('rbac:repair-state', ['--reviewed' => true])->assertSuccessful();
    foreach ([$root, $legacy] as $index => $user) {
        expect($user->fresh()->is_admin)->toBeFalse();
        expect($user->fresh()->auth_version)->not->toBe($nonces[$index]);
        expect($user->fresh()->rbac_managed)->toBeTrue();
    }
    expect(Role::count())->toBe($roleCount);
    expect($root->fresh()->roles()->where('name', 'Super Admin')->exists())->toBeTrue();
    expect(DB::table('security_audit_logs')->where('action', 'rbac.state-repaired')->exists())->toBeTrue();
    $this->artisan('rbac:super-admin', ['user' => $root->id, '--reviewed' => true])->assertSuccessful();
    expect(Rbac::isSuper($root->fresh()))->toBeTrue();
    $this->actingAs($legacy->fresh())->get('/admin/users')->assertForbidden();
});

it('preserves the existing published-insight CMS JSON action alongside the new reader', function () {
    $root = remediationRoot();
    $category = InsightCategory::create(['name' => 'blog']);
    $insight = Insight::create(['uuid' => Str::uuid(), 'category_id' => $category->id, 'title' => 'JSON compatibility', 'slug' => 'json-compatibility', 'content' => '<p>Safe</p>', 'status' => 'published']);
    $this->actingAs($root)->get('/admin/insights/json-compatibility')->assertOk()->assertJsonPath('title', 'JSON compatibility');
    $this->get(route('admin.insights.read', $insight->id))->assertOk()->assertSee('JSON compatibility');
});

it('keeps service product and pricing controls consistent with read and write permissions', function () {
    $root = remediationRoot();
    $viewer = remediationMember($root, ['Viewer']);
    $product = Product::create(['product_name' => 'Pricing fixture', 'product_group' => 'general']);
    $price = $product->pricing()->create(['pricing_name' => 'Basic fixture', 'price' => 10, 'pricing_duration' => 'month']);
    $path = '/admin/products/'.$product->id.'/pricing';
    $this->actingAs($viewer)->get('/admin/products')->assertOk()->assertDontSee('Create new');
    $this->get('/admin/services')->assertOk()->assertDontSee('Create new');
    $this->get($path)->assertOk()->assertSee('Basic fixture')->assertDontSee('Add New Pricing')->assertDontSee('id="pricing-update-', false)->assertDontSee('action="'.route('pricing.destroy', $price->id).'"', false);
    $this->actingAs($root)->get($path)->assertOk()->assertSee('form="pricing-update-'.$price->id.'"', false);
    $this->put('/admin/pricing/'.$price->id, ['pricing_name' => 'Basic fixture', 'price' => 20, 'pricing_duration' => 'year'])->assertRedirect();
    expect((float) $price->fresh()->price)->toBe(20.0);
    $role = app(RbacAdministration::class)->role($root, null, ['name' => 'Pricing deleter', 'permissions' => ['products.view', 'products.delete']]);
    app(RbacAdministration::class)->assign($root, $viewer, ['roles' => [$role->id], 'cms_access' => true, 'is_active' => true]);
    $this->actingAs($viewer->fresh())->get($path)->assertOk()->assertSee('action="'.route('pricing.destroy', $price->id).'"', false)->assertDontSee('id="pricing-update-', false);
    $this->delete('/admin/pricing/'.$price->id)->assertRedirect();
    expect($price->fresh())->toBeNull();
    expect($product->fresh())->not->toBeNull();
});

it('preserves original avatars when an enclosing security transaction rolls back', function () {
    $root = remediationRoot();
    $target = User::factory()->create(['file_path' => 'profile_images/original.png']);
    $disk = Storage::fake('public');
    $disk->put($target->file_path, 'original fixture bytes');
    $audits = DB::table('security_audit_logs')->count();
    DB::beginTransaction();
    try {
        $changed = app(UserAccounts::class)->update($root, $target, $root->auth_version, ['name' => 'Must roll back'], UploadedFile::fake()->create('replacement.png', 1, 'image/png'));
        expect($changed->file_path)->not->toBe($target->file_path);
        $disk->assertExists($target->file_path);
    } finally {
        DB::rollBack();
    }
    expect($target->fresh()->file_path)->toBe('profile_images/original.png');
    expect($target->fresh()->name)->toBe($target->name);
    expect(DB::table('security_audit_logs')->count())->toBe($audits);
    $disk->assertExists($target->file_path);
});

it('preserves literal password input semantics even when a submitted password resembles a hash', function () {
    $root = remediationRoot();
    $target = User::factory()->create();
    $submitted = Hash::make('short');
    $this->actingAs($root)->patchJson('/admin/users/'.$target->id, ['name' => $target->name, 'email' => $target->email, 'password' => $submitted])->assertOk();
    expect(Hash::check($submitted, $target->fresh()->password))->toBeTrue();
    expect(Hash::check('short', $target->fresh()->password))->toBeFalse();
    $this->postJson('/admin/users', ['name' => 'Literal password fixture', 'email' => 'literal-password@fixture.test', 'password' => $submitted])->assertOk();
    $created = User::where('email', 'literal-password@fixture.test')->firstOrFail();
    expect(Hash::check($submitted, $created->password))->toBeTrue();
    expect(Hash::check('short', $created->password))->toBeFalse();
});
