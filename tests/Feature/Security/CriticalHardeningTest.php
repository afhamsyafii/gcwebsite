<?php

use App\Models\Career;
use App\Models\CareerApplication;
use App\Models\CompanyDetails;
use App\Models\Insight;
use App\Models\Menu;
use App\Models\Page;
use App\Models\Service;
use App\Models\User;
use App\Services\Careers\Access;
use App\Support\CmsHtml;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

function securityAdmin(): User
{
    CompanyDetails::firstOrCreate(['company_name' => 'Local test'], ['brand_name' => 'Local test']);
    $user = User::factory()->create();
    $user->forceFill(['is_admin' => true])->save();

    return $user;
}

function securityApplication(): CareerApplication
{
    $career = Career::create(['uuid' => Str::uuid(), 'career_title' => 'Developer', 'slug' => 'developer', 'status' => 'open']);

    return CareerApplication::create(['career_id' => $career->id, 'full_name' => 'Applicant', 'email' => 'applicant@example.test', 'resume_path' => 'resumes/test.pdf']);
}

it('redirects guests and denies ordinary users for administrative reads and writes', function () {
    $target = User::factory()->create();
    $page = Page::create(['page_name' => 'Existing', 'slug' => 'existing', 'is_active' => true]);
    $endpoints = [['GET', '/admin'], ['GET', '/admin/users'], ['GET', '/admin/pages'], ['POST', '/admin/pages'], ['POST', '/admin/services'], ['POST', '/admin/company-setting'], ['POST', '/admin/users'], ['PATCH', '/admin/users/'.$target->id], ['DELETE', '/admin/pages/'.$page->id], ['GET', '/dashboard'], ['GET', '/notifications']];
    foreach ($endpoints as [$method, $path]) {
        $this->call($method, $path)->assertRedirect('/login');
    }
    $ordinary = User::factory()->create();
    $this->actingAs($ordinary);
    foreach ($endpoints as [$method, $path]) {
        $this->call($method, $path)->assertForbidden();
    }
    expect($target->fresh()->email)->toBe($target->email);
    $this->assertDatabaseCount('pages', 1);
});

it('guards every registered CMS route including aliases', function () {
    foreach (app('router')->getRoutes() as $route) {
        if (str_starts_with($route->uri(), 'admin') || in_array($route->uri(), ['dashboard', 'notifications']) || str_starts_with($route->uri(), 'notifications/')) {
            expect($route->gatherMiddleware())->toContain('auth', 'can:admin');
        }
    }
});

it('permits administrators to manage pages and users without granting privilege through HTTP', function () {
    $this->actingAs(securityAdmin())->get('/admin/users')->assertOk();
    $this->post('/admin/pages', ['page_name' => 'New page', 'slug' => 'new-page', 'page_content' => '<p><strong>Welcome</strong></p>', 'is_active' => 1])->assertRedirect();
    $this->assertDatabaseHas('pages', ['slug' => 'new-page']);
    $this->postJson('/admin/users', ['name' => 'New user', 'email' => 'new@example.test', 'password' => 'strong-test-password', 'is_admin' => true])->assertUnprocessable()->assertJsonValidationErrors('is_admin');
    $target = User::factory()->create();
    $this->patchJson('/admin/users/'.$target->id, ['name' => 'Changed', 'email' => 'changed@example.test', 'is_admin' => true])->assertUnprocessable();
    expect($target->fresh()->is_admin)->toBeFalse();
});

it('does not permit mass assignment or self service to promote accounts', function () {
    $user = User::factory()->create();
    $user->fill(['is_admin' => true])->save();
    expect($user->fresh()->is_admin)->toBeFalse();
    $this->actingAs($user)->patchJson('/profile', ['name' => $user->name, 'email' => $user->email, 'is_admin' => true])->assertUnprocessable();
    expect($user->fresh()->is_admin)->toBeFalse();
});

it('sanitizes new and legacy CMS HTML while preserving formatting', function () {
    $unsafe = '<p><strong>Welcome</strong> <a href="https://example.test">link</a></p><script>window.__audit = true</script><img src="/safe.png" onerror="unused()"><a href="javascript:unused()">bad</a><iframe src="https://example.test"></iframe>';
    $clean = app(CmsHtml::class)->clean($unsafe);
    expect($clean)->toContain('<strong>Welcome</strong>', 'https://example.test')->not->toContain('<script', 'onerror', 'javascript:', '<iframe');
    $page = Page::create(['page_name' => 'Legacy', 'slug' => 'legacy', 'page_content' => $unsafe, 'is_active' => true]);
    expect($page->getRawOriginal('page_content'))->not->toContain('<script');
    DB::table('pages')->where('id', $page->id)->update(['page_content' => $unsafe]);
    CompanyDetails::create(['company_name' => 'Local test', 'brand_name' => 'Local test']);
    $this->get('/page/legacy')->assertOk()->assertDontSee('window.__audit', false)->assertSee('<strong>Welcome</strong>', false);
    expect(DB::table('pages')->where('id', $page->id)->value('page_content'))->toBe($unsafe);
    $service = new Service(['service_content' => $unsafe]);
    expect($service->getAttributes()['service_content'])->not->toContain('<script');
    $insight = new Insight(['content' => $unsafe]);
    expect($insight->getAttributes()['content'])->not->toContain('<script');
});

it('rejects non image and misleading executable profile uploads', function (string $name, string $mime) {
    Storage::fake('public');
    $user = User::factory()->create();
    $this->actingAs($user)->patchJson('/profile', ['name' => $user->name, 'email' => $user->email, 'profile_image' => UploadedFile::fake()->create($name, 10, $mime)])->assertUnprocessable()->assertJsonValidationErrors('profile_image');
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
})->with([['avatar.php', 'application/x-httpd-php'], ['avatar.svg', 'image/svg+xml'], ['avatar.html', 'text/html'], ['avatar.jpg.php', 'image/jpeg'], ['large.png', 'application/octet-stream']]);

it('accepts genuine raster profile images and rejects oversized ones', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    // Tiny PNG fixture; no GD extension or generated executable payload is required.
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a9WQAAAAASUVORK5CYII=');
    $this->actingAs($user)->patch('/profile', ['name' => $user->name, 'email' => $user->email, 'profile_image' => UploadedFile::fake()->createWithContent('avatar.png', $png)])->assertSessionHasNoErrors();
    Storage::disk('public')->assertExists($user->fresh()->file_path);
    $this->patchJson('/profile', ['name' => $user->name, 'email' => $user->email, 'profile_image' => UploadedFile::fake()->createWithContent('large.png', $png)->size(2049)])->assertUnprocessable();
});

it('only serves private applicant documents to administrators', function () {
    Storage::fake('local');
    Storage::fake('public');
    $application = securityApplication();
    Storage::disk('local')->put($application->resume_path, 'private test document');
    $url = route('applications.document', [$application, 'resume']);
    $this->get($url)->assertRedirect('/login');
    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
    $this->actingAs(securityAdmin())->get($url)->assertOk()->assertDownload('test.pdf')->assertHeader('X-Content-Type-Options', 'nosniff');
    Storage::disk('public')->assertMissing($application->resume_path);
    $this->get(route('applications.document', [$application, 'unknown']))->assertNotFound();
    $application->update(['resume_path' => '../secret']);
    $this->get($url)->assertNotFound();
});

it('migrates existing documents with verification and supports dry runs and reruns', function () {
    Storage::fake('local');
    Storage::fake('public');
    $application = securityApplication();
    Storage::disk('public')->put($application->resume_path, 'original document');
    $this->artisan('security:privatize-applicant-documents')->assertSuccessful();
    Storage::disk('local')->assertMissing($application->resume_path);
    Storage::disk('public')->assertExists($application->resume_path);
    $this->artisan('security:privatize-applicant-documents', ['--apply' => true])->assertSuccessful();
    expect(Storage::disk('local')->get($application->resume_path))->toBe('original document');
    Storage::disk('public')->assertMissing($application->resume_path);
    $this->artisan('security:privatize-applicant-documents', ['--apply' => true])->assertSuccessful();
});

it('rejects dangerous menu links using the values actually persisted', function () {
    $menu = Menu::create(['menu_name' => 'Main', 'location_name' => 'header', 'visibility' => true]);
    $this->actingAs(securityAdmin())->postJson('/admin/menu-items', ['menu_id' => $menu->id, 'item_name' => 'Bad', 'link_type' => 'custom', 'custom_url' => 'javascript:unused()'])->assertUnprocessable()->assertJsonValidationErrors('custom_url');
});

it('stores approved applicant uploads privately and rejects executable filenames', function () {
    Storage::fake('local');
    Storage::fake('public');
    $application = securityApplication();
    $this->actingAs(securityAdmin());
    $fields = ['_version' => Access::version($application->fresh()), 'full_name' => $application->full_name, 'email' => $application->email, 'status' => 'pending', 'phone' => '0000000000', 'address' => 'Test address'];
    $this->putJson('/admin/applications/'.$application->id, $fields + ['resume_path' => UploadedFile::fake()->createWithContent('document.php', '%PDF-1.4 test document')])->assertUnprocessable()->assertJsonValidationErrors('resume_path');
    expect(Storage::disk('local')->allFiles())->toBeEmpty();
    $this->put('/admin/applications/'.$application->id, $fields + ['resume_path' => UploadedFile::fake()->createWithContent('document.pdf', '%PDF-1.4 test document')])->assertSessionHasNoErrors()->assertRedirect();
    Storage::disk('local')->assertExists($application->fresh()->resume_path);
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

it('does not overwrite a different private document during migration', function () {
    Storage::fake('local');
    Storage::fake('public');
    $application = securityApplication();
    Storage::disk('public')->put($application->resume_path, 'original');
    Storage::disk('local')->put($application->resume_path, 'different');
    expect(fn () => Artisan::call('security:privatize-applicant-documents', ['--apply' => true]))->toThrow(RuntimeException::class);
    expect(Storage::disk('public')->get($application->resume_path))->toBe('original');
    expect(Storage::disk('local')->get($application->resume_path))->toBe('different');
});

it('changes administrator membership only using the trusted CLI command', function () {
    $user = User::factory()->create();
    $this->artisan('security:admin', ['email' => $user->email])->assertSuccessful();
    expect($user->fresh()->is_admin)->toBeTrue();
    $this->artisan('security:admin', ['email' => $user->email, '--revoke' => true])->assertSuccessful();
    expect($user->fresh()->is_admin)->toBeFalse();
});

it('keeps public named links out of the gated CMS', function () {
    expect(route('services.show', 'example', false))->toBe('/services/example');
    expect(route('insights.show', 'example', false))->toBe('/insights/example');
    expect(route('pages.show', 'example', false))->toBe('/page/example');
    expect(route('frontend.insights.index', [], false))->toBe('/insights');
});

it('preserves legitimate CMS page links and rich text tables', function () {
    $menu = Menu::create(['menu_name' => 'Main', 'location_name' => 'header', 'visibility' => true]);
    $this->actingAs(securityAdmin())->post('/admin/menu-items', ['menu_id' => $menu->id, 'item_name' => 'About', 'link_type' => 'page', 'internal_url' => '/about-us', 'visibility' => 1])->assertSessionHasNoErrors()->assertRedirect();
    $this->assertDatabaseHas('menu_items', ['url' => '/about-us']);
    $html = '<h2>Heading</h2><ul><li>Item</li></ul><table><tbody><tr><td colspan="2">Details</td></tr></tbody></table>';
    expect(app(CmsHtml::class)->clean($html))->toContain('<h2>Heading</h2>', '<li>Item</li>', '<td colspan="2">Details</td>');
});
