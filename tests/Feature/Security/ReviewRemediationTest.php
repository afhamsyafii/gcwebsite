<?php

use App\Http\Controllers\Admin\MediaLibraryController;
use App\Models\Career;
use App\Models\CareerApplication;
use App\Models\CompanyDetails;
use App\Models\Employee;
use App\Models\MediaLibrary;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Notification;
use App\Models\Product;
use App\Models\User;
use App\Services\ApplicantDocuments;
use App\Services\Branding\CompanyProfile;
use App\Services\Careers\Access;
use App\Support\SafeUrls;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

function reviewedApplicant(): CareerApplication
{
    $career = Career::create(['uuid' => Str::uuid(), 'career_title' => 'Developer', 'slug' => 'developer', 'status' => 'open']);

    return CareerApplication::create(['career_id' => $career->id, 'full_name' => 'Fixture', 'email' => 'fixture@example.test', 'resume_path' => 'resumes/original.pdf', 'additional_doc_path' => 'additional_docs/original.pdf']);
}
function reviewedValues(): array
{
    return ['_version' => Access::version(CareerApplication::firstOrFail()), 'full_name' => 'Fixture', 'email' => 'fixture@example.test', 'phone' => '0000000000', 'address' => 'Test address', 'status' => 'pending'];
}
function reviewedPdf(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('replacement.pdf', '%PDF-1.4 inert test document');
}

it('retains original bytes and references when replacement storage fails', function ($field) {
    $app = reviewedApplicant();
    $disk = Storage::fake('local');
    $old = $app->$field;
    $disk->put($old, 'original');
    $mock = Mockery::mock(FilesystemAdapter::class);
    $mock->shouldReceive('path')->andReturnUsing(fn (...$args) => $disk->path(...$args));
    $mock->shouldReceive('putFileAs')->andReturn(false);
    $mock->shouldReceive('exists')->andReturn(false);
    Storage::shouldReceive('disk')->with('local')->andReturn($mock);
    $this->actingAs(securityAdmin())->putJson('/admin/applications/'.$app->id, reviewedValues() + [$field => reviewedPdf()])->assertStatus(503);
    expect($app->fresh()->$field)->toBe($old);
    expect($disk->get($old))->toBe('original');
})->with(['resume_path', 'additional_doc_path']);

it('commits verified replacements and follows the applicant detail and download links', function () {
    $disk = Storage::fake('local');
    $app = reviewedApplicant();
    $disk->put($app->resume_path, 'original');
    $disk->put($app->additional_doc_path, 'additional');
    $this->actingAs(securityAdmin())->followingRedirects()->put('/admin/applications/'.$app->id, reviewedValues() + ['resume_path' => reviewedPdf(), 'additional_doc_path' => reviewedPdf()])->assertOk()->assertSee('View Resume');
    $new = $app->fresh();
    expect($disk->get($new->resume_path))->toBe('%PDF-1.4 inert test document');
    $disk->assertMissing('resumes/original.pdf');
    $disk->assertMissing('additional_docs/original.pdf');
    $this->get(route('applications.document', [$new, 'resume']))->assertOk()->assertDownload(basename($new->resume_path));
    $this->assertDatabaseCount('document_file_tasks', 0);
});

it('retains originals and cleans the new orphan when database persistence fails', function () {
    $disk = Storage::fake('local');
    $app = reviewedApplicant();
    $disk->put($app->resume_path, 'original');
    $fail = true;
    CareerApplication::updating(function () use (&$fail) {
        if ($fail) {
            throw new RuntimeException('Simulated database failure');
        }
    });
    try {
        $this->actingAs(securityAdmin())->putJson('/admin/applications/'.$app->id, reviewedValues() + ['resume_path' => reviewedPdf()])->assertStatus(503);
    } finally {
        $fail = false;
    }
    expect($app->fresh()->resume_path)->toBe('resumes/original.pdf');
    expect($disk->allFiles())->toBe(['resumes/original.pdf']);
    $this->assertDatabaseCount('document_file_tasks', 0);
});

it('journals interrupted orphan cleanup, respects grace period and never deletes referenced documents', function () {
    $disk = Storage::fake('local');
    $app = reviewedApplicant();
    $disk->put('resumes/orphan.pdf', 'orphan');
    $disk->put($app->resume_path, 'original');
    $task = DB::table('document_file_tasks')->insertGetId(['path' => 'resumes/orphan.pdf', 'created_at' => now(), 'updated_at' => now()]);
    $this->artisan('security:cleanup-document-files', ['--apply' => true])->assertSuccessful();
    $disk->assertExists('resumes/orphan.pdf');
    DB::table('document_file_tasks')->where('id', $task)->update(['created_at' => now()->subDays(2)]);
    $this->artisan('security:cleanup-document-files')->assertSuccessful();
    $disk->assertExists('resumes/orphan.pdf');
    $this->artisan('security:cleanup-document-files', ['--apply' => true])->assertSuccessful();
    $disk->assertMissing('resumes/orphan.pdf');
    $task = DB::table('document_file_tasks')->insertGetId(['path' => $app->resume_path, 'created_at' => now()->subDays(2), 'updated_at' => now()]);
    expect(app(ApplicantDocuments::class)->cleanup($task))->toBeFalse();
    $disk->assertExists($app->resume_path);
});

it('retains durable cleanup tasks when old-file deletion fails after a successful commit', function () {
    $disk = Storage::fake('local');
    $app = reviewedApplicant();
    $disk->put($app->resume_path, 'original');
    $mock = Mockery::mock(FilesystemAdapter::class);
    foreach (['path', 'putFileAs', 'exists', 'get'] as $method) {
        $mock->shouldReceive($method)->andReturnUsing(fn (...$args) => $disk->$method(...$args));
    }
    $mock->shouldReceive('delete')->andReturn(false);
    Storage::shouldReceive('disk')->with('local')->andReturn($mock);
    $this->actingAs(securityAdmin())->put('/admin/applications/'.$app->id, reviewedValues() + ['resume_path' => reviewedPdf()])->assertRedirect();
    expect($app->fresh()->resume_path)->not->toBe('resumes/original.pdf');
    $disk->assertExists('resumes/original.pdf');
    $this->assertDatabaseHas('document_file_tasks', ['path' => 'resumes/original.pdf']);
});

it('rejects dangerous or malformed navigation URLs', function ($url) {
    expect(SafeUrls::link($url))->toBeNull();
})->with([
    'javascript:/*inert*/', 'data:text/html,inert', '//evil.example', '/\\evil.example', '/%2f%2fevil.example', "https://example.test/\n", 'https://user@example.test/', 'https://', 'https://example.test/%0dheader',
]);
it('preserves legitimate navigation and product destinations', function ($url) {
    expect(SafeUrls::link($url))->toBe($url);
})->with(['/about-us', '#section', 'https://example.test/path?q=hello%20world', 'http://example.test']);
it('accepts only approved map embed URLs', function () {
    expect(SafeUrls::map('https://www.google.com/maps/embed?pb=example'))->not->toBeNull();
    foreach (['javascript:/*inert*/', 'data:text/html,inert', 'https://evil.example/maps/embed', 'https://www.google.com.evil.example/maps/embed', 'http://www.google.com/maps/embed', 'https://www.google.com/maps/embed/../redirect', 'https://user@www.google.com/maps/embed'] as $url) {
        expect(SafeUrls::map($url))->toBeNull();
    }
    $this->actingAs(securityAdmin())->postJson('/admin/company-setting', ['_version' => CompanyProfile::version(CompanyDetails::first()), 'company_name' => 'Fixture', 'map_embed' => 'javascript:/*inert*/'])->assertUnprocessable();
    $this->post('/admin/company-setting', ['_version' => CompanyProfile::version(CompanyDetails::first()), 'company_name' => 'Fixture', 'map_embed' => 'https://www.google.com/maps/embed?pb=example'])->assertSessionHasNoErrors();
    $this->get('/contact-us')->assertOk()->assertSee('data-office-map="https://www.google.com/maps/embed?pb=example"', false)->assertDontSee('<iframe', false);
});
it('does not render dangerous legacy attributes and preserves raw evidence', function () {
    CompanyDetails::create(['company_name' => 'Fixture', 'brand_name' => 'Fixture', 'map_embed' => 'javascript:/*legacy*/', 'facebook' => 'data:text/html,inert']);
    $menu = Menu::create(['menu_name' => 'Main', 'location_name' => 'header', 'visibility' => true]);
    $item = MenuItem::create(['menu_id' => $menu->id, 'item_name' => 'Legacy', 'url' => 'javascript:/*legacy*/', 'visibility' => true]);
    $this->get('/')->assertOk()->assertDontSee('href="javascript:', false)->assertDontSee('href="data:', false);
    $this->get('/contact-us')->assertOk()->assertDontSee('<iframe', false);
    expect($item->fresh()->url)->toBeNull();
    expect($item->getRawOriginal('url'))->toBe('javascript:/*legacy*/');
});

it('revokes prior sessions on password recovery and permits a subsequent real login', function ($driver) {
    config(['session.driver' => $driver]);
    $user = securityAdmin();
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect();
    $prior = session()->get('auth_version');
    $oldIdentity = [Auth::guard('web')->getName() => $user->id, 'auth_version' => $prior];
    // Reset from a separate guest context while preserving the other client's identity.
    Auth::forgetGuards();
    session()->flush();
    $token = Password::createToken($user);
    $this->post('/reset-password', ['email' => $user->email, 'token' => $token, 'password' => 'new-test-password', 'password_confirmation' => 'new-test-password'])->assertRedirect('/login');
    Auth::forgetGuards();
    session()->flush();
    $this->withSession($oldIdentity)->get('/admin/users')->assertRedirect('/login');
    expect($user->fresh()->auth_version)->not->toBe($prior);
    $this->post('/login', ['email' => $user->email, 'password' => 'new-test-password'])->assertRedirect();
    $this->get('/admin/users')->assertOk();
})->with(['array', 'file', 'database', 'cookie']);

it('invalidates unversioned sessions and revoked roles without allowing HTTP epoch assignment', function () {
    $user = securityAdmin();
    $this->actingAs($user);
    session()->forget('auth_version');
    $this->get('/admin/users')->assertRedirect('/login');
    $this->actingAs($user);
    $user->forceFill(['is_admin' => false])->save();
    $this->get('/admin/users')->assertRedirect('/login');
    expect($user->toArray())->not->toHaveKey('auth_version');
    $before = $user->auth_version;
    $user->fill(['auth_version' => 'forged'])->save();
    expect($user->fresh()->auth_version)->toBe($before);
});

it('uses CSRF-protected notification mutations and rejects old GET actions', function () {
    $note = Notification::create(['type' => 'contact', 'title' => 'Fixture', 'message' => 'Test', 'link' => 'javascript:/*inert*/', 'is_read' => false]);
    $this->actingAs(securityAdmin())->get(route('notifications.read', $note))->assertStatus(405);
    expect($note->fresh()->is_read)->toBeFalse();
    $this->patch(route('notifications.read', $note))->assertRedirect(route('admin.notifications'));
    expect($note->fresh()->is_read)->toBeTrue();
    $this->get('/admin/users')->assertOk()->assertSee('name="_token"', false)->assertSee('value="PATCH"', false);
    // Enable Laravel's real CSRF check (normally bypassed by the testing environment).
    $this->app->instance('env', 'staging');
    $this->patch(route('admin.notifications.markAllRead'))->assertStatus(419);
    $this->patch(route('admin.notifications.markAllRead'), ['_token' => session()->token()])->assertRedirect();
});

it('resolves only local media paths from absolute storage URLs', function () {
    $url = rtrim(config('filesystems.disks.public.url'), '/').'/media/fixture.pdf';
    expect(SafeUrls::mediaPath($url))->toBe('media/fixture.pdf');
    foreach (['https://evil.example/storage/media/fixture.pdf', $url.'/../secret', 'media/../../secret', 'https://example.test/media/fixture.pdf'] as $bad) {
        expect(SafeUrls::mediaPath($bad))->toBeNull();
    }
});

it('rejects old remembered sessions after recovery and revokes sessions on admin password changes', function () {
    $user = securityAdmin();
    $this->post('/login', ['email' => $user->email, 'password' => 'password', 'remember' => true])->assertRedirect();
    $user->refresh();
    $recaller = Auth::guard('web')->getRecallerName();
    $cookie = $user->id.'|'.$user->remember_token.'|'.$user->getAuthPassword();
    $prior = session('auth_version');
    Auth::forgetGuards();
    session()->flush();
    $this->post('/reset-password', ['email' => $user->email, 'token' => Password::createToken($user), 'password' => 'new-test-password', 'password_confirmation' => 'new-test-password'])->assertRedirect('/login');
    Auth::forgetGuards();
    session()->flush();
    $this->withCookie($recaller, $cookie)->get('/admin/users')->assertRedirect('/login');
    expect($user->fresh()->auth_version)->not->toBe($prior);
    $this->withCookie($recaller, '');
    $admin = securityAdmin();
    $this->actingAs($admin)->patchJson('/admin/users/'.$user->id, ['name' => $user->name, 'email' => $user->email, 'password' => 'third-test-password'])->assertOk();
    expect(Hash::check('third-test-password', $user->fresh()->password))->toBeTrue();
});

it('cleans a local media file referenced by an absolute URL without deleting foreign paths', function () {
    $disk = Storage::fake('public');
    $router = app('router');
    $router->get('/review-media', fn () => 'media')->name('admin.media_library.index');
    $router->delete('/review-media/{mediaLibrary}', [MediaLibraryController::class, 'destroy'])->middleware(['web', 'auth', 'can:admin']);
    $router->getRoutes()->refreshNameLookups();
    $disk->put('media/local.pdf', 'local');
    $disk->put('media/foreign.pdf', 'keep');
    foreach (['local' => rtrim(config('filesystems.disks.public.url'), '/').'/media/local.pdf', 'foreign' => 'https://evil.example/storage/media/foreign.pdf'] as $name => $url) {
        $media = MediaLibrary::create(['file_name' => $name, 'file_type' => 'pdf', 'url' => $url, 'size' => 5, 'uploaded_by' => securityAdmin()->id]);
        $this->actingAs(securityAdmin())->delete('/review-media/'.$media->id)->assertRedirect();
    }
    $disk->assertMissing('media/local.pdf');
    $disk->assertExists('media/foreign.pdf');
});

it('rejects mismatched stored document bytes before changing references', function () {
    $disk = Storage::fake('local');
    $app = reviewedApplicant();
    $disk->put($app->resume_path, 'original');
    $mock = Mockery::mock(FilesystemAdapter::class);
    $mock->shouldReceive('putFileAs')->andReturnUsing(function ($folder, $file, $name) use ($disk) {
        $path = $folder.'/'.$name;
        $disk->put($path, 'corrupt');

        return $path;
    });
    foreach (['exists', 'get', 'delete'] as $method) {
        $mock->shouldReceive($method)->andReturnUsing(fn (...$args) => $disk->$method(...$args));
    }
    Storage::shouldReceive('disk')->with('local')->andReturn($mock);
    $this->actingAs(securityAdmin())->putJson('/admin/applications/'.$app->id, reviewedValues() + ['resume_path' => reviewedPdf()])->assertStatus(503);
    expect($app->fresh()->resume_path)->toBe('resumes/original.pdf');
    expect($disk->allFiles())->toBe(['resumes/original.pdf']);
});

it('checks legacy employee and product links without rewriting stored values', function () {
    $team = new Employee(['employee_twitter' => 'javascript:/*inert*/']);
    expect($team->employee_twitter)->toBeNull();
    $product = new Product(['product_url' => 'data:text/html,inert']);
    expect($product->product_url)->toBeNull();
    $product->product_url = 'example.test/software';
    expect($product->product_url)->toBe('https://example.test/software');
    $this->actingAs(securityAdmin())->patchJson('/profile', ['name' => 'Fixture', 'email' => 'fixture@example.test', 'auth_version' => 'forged'])->assertUnprocessable()->assertJsonValidationErrors('auth_version');
});

it('migrates existing accounts without losing data and revokes legacy remembered logins', function () {
    $user = securityAdmin();
    $id = $user->id;
    $migration = require database_path('migrations/2026_11_16_000001_add_auth_version_and_document_cleanup.php');
    $migration->down();
    $migration->up();
    $existing = $user->fresh();
    expect($existing->id)->toBe($id);
    expect($existing->is_admin)->toBeTrue();
    expect($existing->remember_token)->toBeNull();
    $this->assertDatabaseCount('users', 1);
    $this->post('/login', ['email' => $existing->email, 'password' => 'password'])->assertRedirect();
    $this->get('/admin/users')->assertOk();
});

it('denies notification writes to guests and ordinary users', function () {
    $note = Notification::create(['type' => 'contact', 'title' => 'Fixture', 'message' => 'Test', 'is_read' => false]);
    $this->patch(route('notifications.read', $note))->assertRedirect('/login');
    $this->actingAs(User::factory()->create())->patch(route('notifications.read', $note))->assertForbidden();
    expect($note->fresh()->is_read)->toBeFalse();
});
