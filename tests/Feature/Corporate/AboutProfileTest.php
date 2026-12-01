<?php

use App\Models\Accomplishment;
use App\Models\CompanyDetails;
use App\Models\CorporateProfile;
use App\Models\Employee;
use App\Models\Institution;
use App\Models\Partner;
use App\Models\Role;
use App\Models\User;
use App\Security\Rbac;
use App\Services\RbacAdministration;
use App\Services\Website\Administration;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

function corporateOwner(): User
{
    $owner = User::factory()->create();
    Artisan::call('rbac:super-admin', ['user' => $owner->id, '--reviewed' => true]);

    return $owner->fresh();
}

function corporateStaff(User $owner, array $permissions): User
{
    $role = app(RbacAdministration::class)->role($owner, null, ['name' => 'Corporate fixture role', 'permissions' => $permissions]);
    $member = User::factory()->create();
    app(RbacAdministration::class)->assign($owner, $member, ['roles' => [$role->id], 'cms_access' => true, 'is_active' => true]);

    return $member->fresh();
}

function corporateVersion(): string
{
    return Administration::version(CorporateProfile::current());
}

function corporateMilestone(string $date, string $title, array $extra = []): array
{
    return $extra + ['date' => $date, 'title' => $title, 'description' => 'Synthetic fixture milestone', 'is_active' => '1'];
}

function corporateEmployee(array $extra = []): Employee
{
    return Employee::create($extra + ['employee_name' => 'Synthetic Person', 'employee_designation' => 'Team fixture', 'file_path' => '', 'sort_order' => 0])->fresh();
}

it('uses factual company identity and canonical metadata without inventing optional content', function () {
    CompanyDetails::create(['company_name' => 'Fixture Legal Company', 'brand_name' => 'Fixture Brand']);
    $html = $this->get('/about-us')->assertOk()->assertHeader('X-Robots-Tag', 'index,follow')
        ->assertSee('<link rel="canonical" href="https://goldcheers.com.my/about-us">', false)
        ->assertSee('About Fixture Brand')->assertSee('Fixture Legal Company')
        ->assertDontSee('Our vision.')->assertDontSee('Every milestone.')->assertDontSee('Meet our team')
        ->assertDontSee('Corporate media')->assertDontSee('consult-hero', false)->getContent();
    expect(substr_count($html, '<h1'))->toBe(1);
    $this->get('/sitemap.xml')->assertOk()->assertSee('/about-us')->assertDontSee('/corporate-profile');
    $this->get('/about-us/captions.vtt')->assertNotFound();
});

it('requires explicit view and update grants and keeps preview private', function () {
    $owner = corporateOwner();
    $this->get('/admin/corporate-profile/preview')->assertRedirect('/login');
    $legacy = User::factory()->create(['is_admin' => true, 'rbac_managed' => false]);
    $this->actingAs($legacy)->get('/admin/corporate-profile')->assertForbidden();

    $viewer = corporateStaff($owner, ['corporate_profile.view']);
    $this->actingAs($viewer)->get('/admin/corporate-profile')->assertOk()->assertDontSee('Save and publish profile');
    $this->get('/admin/corporate-profile/preview')->assertOk()->assertSee('Saved profile preview.')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertHeader('Cache-Control', 'no-store, private');
    $this->put('/admin/corporate-profile', ['_version' => corporateVersion()])->assertForbidden();
    $this->assertDatabaseEmpty('corporate_profiles');
    expect(Rbac::catalog())->toContain('corporate_profile.view', 'corporate_profile.update');
    expect(Role::findByName('Administrator')->permissions->pluck('name'))->not->toContain('corporate_profile.update');
});

it('rechecks Corporate Profile session authorization after staging media', function () {
    Storage::fake('public');
    $editor = corporateStaff(corporateOwner(), ['corporate_profile.view', 'corporate_profile.update']);
    $disk = Storage::disk('public');
    $staging = Mockery::mock($disk)->makePartial();
    $staging->shouldReceive('putFileAs')->once()->andReturnUsing(function ($folder, $file, $name) use ($disk, $editor) {
        $saved = $disk->putFileAs($folder, $file, $name);
        Rbac::mutate(fn () => Rbac::revoke($editor));

        return $saved;
    });
    Storage::shouldReceive('disk')->with('public')->andReturn($staging);

    $this->actingAs($editor)->put('/admin/corporate-profile', [
        '_version' => corporateVersion(),
        'hero_heading' => 'Rejected edit',
        'hero_image' => UploadedFile::fake()->image('hero.png'),
        'hero_image_alt' => 'Synthetic company image',
    ])->assertRedirect('/login');
    $this->assertDatabaseEmpty('corporate_profiles');
    $this->assertDatabaseMissing('security_audit_logs', ['action' => 'corporate_profile.updated']);
    expect($disk->allFiles('corporate_images'))->toBe([]);
    $this->get('/admin/corporate-profile/preview')->assertRedirect('/login');
});

it('saves structured content atomically and renders approved milestones, order and safe markup', function () {
    $this->actingAs(corporateOwner())->put('/admin/corporate-profile', [
        '_version' => corporateVersion(),
        'hero_heading' => "Fixture purpose.\nFixture direction.",
        'vision' => 'A configured vision.',
        'introduction_content' => '<h1>Extra heading</h1><p><strong>Approved copy</strong><img src="https://example.test/ignored.png"></p>',
        'values' => [
            ['title' => 'Second public value', 'description' => 'Fixture', 'icon' => 'BI BI-LIGHTBULB', 'is_active' => 1, 'sort_order' => 22],
            ['title' => 'First public value', 'description' => 'Fixture', 'icon' => 'bi-shield-check', 'is_active' => 1, 'sort_order' => 7],
            ['title' => 'Hidden value', 'description' => 'Fixture', 'is_active' => 0],
        ],
        'milestones' => [
            corporateMilestone('2024-02-29', 'Exact date fixture'),
            corporateMilestone('2004', 'Year-only fixture'),
            corporateMilestone('2019-05', 'Month-year fixture'),
            corporateMilestone('2022', 'Hidden milestone', ['is_active' => '0']),
        ],
    ])->assertSessionHasNoErrors()->assertRedirect('/admin/corporate-profile');

    $this->get('/about-us')->assertOk()->assertSee('Fixture direction.')
        ->assertSee('<strong>Approved copy</strong>', false)->assertDontSee('ignored.png', false)
        ->assertDontSee('<h1>Extra heading</h1>', false)->assertDontSee('Our mission.')
        ->assertSeeInOrder(['First public value', 'Second public value', 'Year-only fixture', 'Month-year fixture', 'Exact date fixture'])
        ->assertSee('datetime="2004"', false)->assertSee('May 2019')->assertSee('29 February 2024')->assertSee('bi bi-shield-check')
        ->assertDontSee('Hidden milestone')->assertDontSee('Hidden value');
    $this->assertDatabaseHas('security_audit_logs', ['action' => 'corporate_profile.updated']);
});

it('validates structured dates, icons and allowlisted captioned media', function () {
    $this->actingAs(corporateOwner());
    $base = ['_version' => corporateVersion()];
    $this->putJson('/admin/corporate-profile', $base + [
        'values' => [['title' => 'Fixture', 'description' => 'Fixture', 'icon' => 'bi-nonexistent-fixture']],
        'milestones' => [corporateMilestone('2023-02-29', 'Invalid date')],
        'show_video' => 1,
    ])->assertUnprocessable()->assertJsonValidationErrors(['values.0.icon', 'milestones.0.date']);
    $this->putJson('/admin/corporate-profile', $base + ['show_video' => 1, 'video_captions' => 'Not a caption'])->assertUnprocessable()->assertJsonValidationErrors('video_captions');
    $this->putJson('/admin/corporate-profile', $base + [
        'show_video' => 1,
        'video_captions' => "WEBVTT\n\nSTYLE\n::cue { background-image: url(https://media.example.test/fixture.png) }\n\n00:00:00.000 --> 00:00:01.000\nCaption.",
    ])->assertUnprocessable()->assertJsonValidationErrors('video_captions');
    $this->put('/admin/corporate-profile', $base + [
        'show_video' => 1, 'video_captions' => "WEBVTT\n\n00:00:00.000 --> 00:00:01.000\n<fixture> Caption.",
        'video_transcript' => 'Transcript fixture.',
    ])->assertSessionHasNoErrors()->assertRedirect();
    $this->get('/about-us')->assertSee('preload="none"', false)->assertSee('kind="captions"', false)
        ->assertSee('Transcript fixture.')->assertDontSee(' autoplay', false)
        ->assertSee('aria-label="Watch our corporate film"', false)->assertDontSeeText('Watch our corporate film')
        ->assertSee('Digital@GC company signage')
        ->assertSee('corporate_film=1#about-film-player', false)
        ->assertDontSee('Corporate media')->assertSeeInOrder(['Who we are', 'aria-label="Watch our corporate film"', 'Explore Careers'], false);
    $this->get('/about-us?corporate_film=1')->assertOk()->assertSee('id="about-film-player"', false)
        ->assertSee('Close the film')->assertDontSee('<template data-about-film-sources>', false);
    $this->get('/admin/corporate-profile/preview')->assertOk()
        ->assertSee('aria-label="Watch our corporate film"', false)->assertDontSeeText('Watch our corporate film')
        ->assertHeader('Cache-Control', 'no-store, private')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $this->get('/about-us/captions.vtt')->assertOk()->assertHeader('Content-Type', 'text/vtt; charset=UTF-8')
        ->assertHeader('X-Content-Type-Options', 'nosniff')->assertSee('&lt;fixture&gt;', false);
});

it('keeps the company photograph and hides film controls for disabled or invalid media', function () {
    Storage::fake('public');
    Storage::disk('public')->put('corporate_images/fixture.png', file_get_contents(public_path('img/default-logo.png')));
    $profile = CorporateProfile::current();
    $profile->profile_key = CorporateProfile::KEY;
    $profile->fill(['introduction_image_path' => 'corporate_images/fixture.png', 'introduction_image_alt' => 'Synthetic company photograph',
        'show_video' => false, 'video_captions' => "00:00:00.000 --> 00:00:01.000\nCaption."])->save();
    $this->get('/about-us')->assertOk()->assertSee('Synthetic company photograph')->assertDontSee('data-about-film-link', false)
        ->assertDontSee('Watch our corporate film');
    $profile->update(['show_video' => true, 'video_captions' => 'Invalid caption']);
    $this->get('/about-us')->assertOk()->assertSee('Synthetic company photograph')->assertDontSee('data-about-film-link', false)
        ->assertDontSee('Watch our corporate film');
    $this->get('/about-us/captions.vtt')->assertNotFound();
});

it('pages both partner inventories independently and exposes records past the previous cap', function () {
    Partner::insert(array_map(fn ($id) => ['partner_name' => "Business fixture {$id}.", 'file_path' => ''], range(1, 67)));
    Institution::insert(array_map(fn ($id) => ['institution_name' => "Education fixture {$id}.", 'file_path' => ''], range(1, 50)));
    $first = $this->get('/about-us')->assertOk()->assertSee('Business fixture 24.')->assertSee('Education fixture 24.')
        ->assertDontSee('Business fixture 25.')->assertDontSee('Education fixture 25.');
    [, $business] = $first->viewData('partnerGroups')['business'];
    $second = $this->get($business->nextPageUrl())->assertOk()->assertSee('Business fixture 25.')
        ->assertSee('Education fixture 1.')->assertDontSee('Business fixture 24.');
    [, $education] = $second->viewData('partnerGroups')['education'];
    $both = $this->get($education->nextPageUrl())->assertOk()->assertSee('Business fixture 25.')->assertSee('Education fixture 25.');
    [, $business] = $both->viewData('partnerGroups')['business'];
    $last = $this->get($business->nextPageUrl())->assertOk()->assertSee('Business fixture 67.')->assertSee('Education fixture 25.')
        ->assertDontSee('Business fixture 25.');
    [, $business] = $last->viewData('partnerGroups')['business'];
    expect($business->nextPageUrl())->toBeNull();
    $this->get($business->previousPageUrl())->assertOk()->assertSee('Business fixture 25.')->assertSee('Education fixture 25.');
    $this->get('/about-us?business_partners[]=1')->assertNotFound();
    $this->get('/about-us?business_partners=e30')->assertNotFound();
});

it('keeps the previous profile media and rows after a stale or failed adoption', function () {
    Storage::fake('public');
    $this->actingAs(corporateOwner());
    $initial = corporateVersion();
    $image = fn () => UploadedFile::fake()->image('fixture.png', 120, 80);
    $this->put('/admin/corporate-profile', [
        '_version' => $initial, 'hero_image' => $image(), 'hero_image_alt' => 'Company fixture',
        'milestones' => [corporateMilestone('2010', 'Initial milestone', ['image' => $image(), 'image_alt' => 'Milestone fixture'])],
    ])->assertSessionHasNoErrors()->assertRedirect();
    $saved = CorporateProfile::current();
    $disk = Storage::disk('public');
    $paths = $disk->allFiles('corporate_images');
    expect($paths)->toHaveCount(2);
    $this->put('/admin/corporate-profile', ['_version' => $initial, 'hero_image' => $image(), 'hero_image_alt' => 'Stale image'])->assertConflict();
    expect($disk->allFiles('corporate_images'))->toBe($paths);

    DB::unprepared("CREATE TRIGGER reject_corporate_audit BEFORE INSERT ON security_audit_logs WHEN NEW.action = 'corporate_profile.updated' BEGIN SELECT RAISE(ABORT, 'synthetic audit failure'); END");
    try {
        $this->put('/admin/corporate-profile', [
            '_version' => corporateVersion(), 'hero_image' => $image(), 'hero_image_alt' => 'Rejected',
        ])->assertServiceUnavailable();
    } finally {
        DB::unprepared('DROP TRIGGER reject_corporate_audit');
    }
    expect(CorporateProfile::current()->milestones)->toBe($saved->milestones);
    expect($disk->allFiles('corporate_images'))->toBe($paths);
});

it('shows eligible records while protecting hidden people and unapproved social links', function () {
    Storage::fake('public');
    Storage::disk('public')->put('logos/company.png', file_get_contents(public_path('img/default-logo.png')));
    Partner::create(['partner_name' => 'Configured Business', 'file_path' => 'logos/company.png']);
    Institution::create(['institution_name' => 'Configured Institute', 'file_path' => 'logos/missing.png']);
    foreach ([true, false] as $active) {
        Accomplishment::create(['accomplishment_name' => $active ? 'Public award' : 'Hidden award', 'file_path' => 'logos/company.png',
            'desc' => 'Award fixture', 'award_by' => 'Fixture Organisation', 'award_date' => '2021-08-17', 'is_active' => $active]);
    }
    corporateEmployee(['employee_name' => 'Team Person', 'is_public' => true, 'sort_order' => 7,
        'employee_linkedln' => 'https://www.linkedin.com/in/unapproved-fixture', 'employee_instagram' => 'https://instagram.com/hidden-fixture']);
    corporateEmployee(['employee_name' => 'Leading Person', 'is_public' => true, 'is_leadership' => true,
        'employee_linkedln' => 'https://www.linkedin.com/in/approved-fixture', 'publish_linkedin' => true, 'file_path' => 'logos/missing.png']);
    corporateEmployee(['employee_name' => 'Hidden Person', 'is_public' => false]);
    $this->get('/about-us')->assertOk()->assertSee('Configured Institute')->assertSee('Public award')->assertSee('17 August 2021')
        ->assertSeeInOrder(['Leadership', 'Leading Person', 'Meet our team', 'Team Person'])
        ->assertSee('https://www.linkedin.com/in/approved-fixture', false)
        ->assertDontSee('unapproved-fixture')->assertDontSee('hidden-fixture')->assertDontSee('Hidden Person')->assertDontSee('Hidden award')->assertDontSee('logos/missing.png');
    $this->get('/')->assertOk()->assertSee('Configured Business')->assertSee('Public award')->assertDontSee('Hidden award');
});

it('rechecks employee sessions after upload staging and protects stale edits and old portraits', function () {
    $owner = corporateOwner();
    $member = corporateStaff($owner, ['employees.view', 'employees.update']);
    Storage::fake('public');
    $profile = corporateEmployee(['file_path' => 'employee_images/old.png']);
    $disk = Storage::disk('public');
    $disk->put($profile->file_path, 'fixture');
    $endpoint = '/admin/employees/'.$profile->id;
    $attrs = ['employee_name' => 'Edited Person', 'employee_designation' => 'Fixture lead', '_version' => Administration::version($profile)];
    $this->actingAs($member)->post('/admin/employees', $attrs)->assertForbidden();
    $this->put($endpoint, $attrs + ['publish_linkedin' => 1, 'employee_linkedln' => 'https://example.test/in/fixture'])->assertSessionHasErrors('employee_linkedln');

    $mock = Mockery::mock($disk)->makePartial();
    $mock->shouldReceive('putFileAs')->once()->andReturnUsing(function ($folder, $file, $name) use ($disk, $member) {
        $saved = $disk->putFileAs($folder, $file, $name);
        Rbac::mutate(fn () => Rbac::revoke($member));

        return $saved;
    });
    Storage::shouldReceive('disk')->with('public')->andReturn($mock);
    $this->put($endpoint, $attrs + ['file_path' => UploadedFile::fake()->image('portrait.png')])->assertRedirect('/login');
    expect($profile->fresh()->file_path)->toBe('employee_images/old.png');
    expect($disk->allFiles('employee_images'))->toBe(['employee_images/old.png']);

    $this->actingAs($member->fresh())->put($endpoint, $attrs)->assertSessionHasNoErrors()->assertRedirect('/admin/employees');
    $this->put($endpoint, $attrs)->assertConflict();
    $this->assertDatabaseHas('security_audit_logs', ['action' => 'employee.updated', 'actor_id' => $member->id]);
});

it('enforces employee deletion grants and versions while retaining portraits', function () {
    Storage::fake('public');
    $root = corporateOwner();
    $viewer = corporateStaff($root, ['employees.view']);
    $portrait = 'employee_images/synthetic.png';
    Storage::disk('public')->put($portrait, 'Approved portrait fixture');
    $employee = corporateEmployee(['file_path' => $portrait, 'is_public' => true]);
    $route = '/admin/employees/'.$employee->id;
    $version = Administration::version($employee);

    $this->actingAs($viewer)->delete($route, ['_version' => $version])->assertForbidden();
    $this->actingAs($root)->delete($route, ['_version' => str_repeat('0', 64)])->assertConflict();
    $this->assertModelExists($employee);
    $this->delete($route, ['_version' => $version])->assertRedirect('/admin/employees');
    $this->assertModelMissing($employee);
    $this->assertDatabaseHas('security_audit_logs', ['action' => 'employee.deleted', 'actor_id' => $root->id]);
    Storage::disk('public')->assertExists($portrait);
});

it('preserves employees and original links when upgrading an already populated database', function () {
    $migration = require database_path('migrations/2026_11_30_120000_create_corporate_profile_and_extend_employees.php');
    // The feature suite provides a transient SQLite transaction for this compatibility check.
    $migration->down();
    $id = DB::table('employees')->insertGetId(['employee_name' => 'Legacy profile', 'employee_designation' => 'Legacy title',
        'employee_linkedln' => 'https://www.linkedin.com/in/legacy-fixture', 'file_path' => 'employee_images/legacy.png']);
    $migration->up();
    $legacy = Employee::findOrFail($id);
    expect($legacy->is_public)->toBeTrue();
    expect($legacy->publish_linkedin)->toBeFalse();
    expect($legacy->file_path)->toBe('employee_images/legacy.png');
    expect($legacy->getRawOriginal('employee_linkedln'))->toBe('https://www.linkedin.com/in/legacy-fixture');
    expect(corporateEmployee()->fresh()->is_public)->toBeFalse();
    $this->assertDatabaseEmpty('corporate_profiles');
});

it('rejects incomplete employee image files and rolls back failed portrait adoption', function () {
    Storage::fake('public');
    $root = corporateOwner();
    $employee = corporateEmployee(['file_path' => 'employee_images/previous.png']);
    $disk = Storage::disk('public');
    $disk->put($employee->file_path, 'existing portrait fixture');
    $route = '/admin/employees/'.$employee->id;
    $data = ['employee_name' => 'Rejected portrait change', 'employee_designation' => 'Fixture',
        '_version' => Administration::version($employee)];
    $complete = UploadedFile::fake()->image('sample.png');
    $truncated = substr(file_get_contents($complete->getRealPath()), 0, -12);
    $this->actingAs($root)->put($route, $data + [
        'file_path' => UploadedFile::fake()->createWithContent('incomplete.png', $truncated),
    ])->assertSessionHasErrors('file_path');

    DB::unprepared("CREATE TRIGGER reject_employee_audit BEFORE INSERT ON security_audit_logs WHEN NEW.action = 'employee.updated' BEGIN SELECT RAISE(ABORT, 'synthetic audit failure'); END");
    try {
        $this->put($route, $data + ['file_path' => UploadedFile::fake()->image('replacement.png')])->assertServiceUnavailable();
    } finally {
        DB::unprepared('DROP TRIGGER reject_employee_audit');
    }
    expect($employee->fresh()->getRawOriginal())->toBe($employee->getRawOriginal());
    expect($disk->allFiles('employee_images'))->toBe(['employee_images/previous.png']);
    expect($disk->get($employee->file_path))->toBe('existing portrait fixture');
});
