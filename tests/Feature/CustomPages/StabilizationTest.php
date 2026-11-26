<?php

use App\Models\CompanyDetails;
use App\Models\CustomForm;
use App\Models\Faq;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeCategory;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\PageGroup;
use App\Models\Role;
use App\Models\User;
use App\Security\Rbac;
use App\Services\CmsPublishing;
use App\Services\CustomPageAssets;
use App\Services\Forms\CmsFormBlocks;
use App\Services\RbacAdministration;
use App\Services\Seo\CmsDocument;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

function customRoot(): User
{
    CompanyDetails::firstOrCreate(['company_name' => 'Custom page fixture'], ['brand_name' => 'Gold-Cheers']);
    $user = User::factory()->create();
    Artisan::call('rbac:super-admin', ['user' => $user->id, '--reviewed' => true]);

    return $user->fresh();
}

function customHtml(string $content = '<!doctype html><html><body><h1>Original uploaded page</h1></body></html>'): UploadedFile
{
    return UploadedFile::fake()->createWithContent('page.html', $content);
}

function customZip(array $entries, bool $link = false): UploadedFile
{
    $file = tempnam(sys_get_temp_dir(), 'gc-custom-test-');
    $zip = new ZipArchive;
    $zip->open($file, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    foreach ($entries as $name => $content) {
        $zip->addFromString($name, $content);
        if ($link && $name !== 'index.html') {
            $zip->setExternalAttributesName($name, ZipArchive::OPSYS_UNIX, 0120777 << 16);
        }
    }
    $zip->close();
    $bytes = file_get_contents($file);
    unlink($file);

    return UploadedFile::fake()->createWithContent('site.zip', $bytes);
}

function customUploaded(User $root): Page
{
    return app(CmsPublishing::class)->page($root, $root->auth_version, null, ['page_name' => 'Uploaded', 'page_type' => 'html', 'is_active' => true], customHtml())->fresh();
}

beforeEach(function () {
    Storage::fake('local');
});

it('retains the page permissions five defaults and main page endpoints', function () {
    $root = customRoot();
    expect(Rbac::catalog())->toContain('pages.view', 'pages.create', 'pages.update', 'pages.delete', 'pages.publish');
    expect(Role::where('is_system', true)->count())->toBe(5);
    $this->actingAs($root)->get('/admin/pages')->assertOk();
    $this->get('/admin/pages/create')->assertOk()->assertSee('Create Custom Page');
    $this->get('/admin/page-groups')->assertOk();
    $this->post('/admin/pages', ['page_name' => 'Legacy API', 'page_content' => '<p>Kept</p>', 'is_active' => true])->assertRedirect(route('pages.index'));
    $this->get('/page/legacy-api')->assertOk()->assertSee('<p>Kept</p>', false);
});

it('creates edits and deletes empty page groups without silently changing their URLs', function () {
    $root = customRoot();
    $this->actingAs($root)->post('/admin/page-groups', ['group_name' => 'Products'])->assertSessionHasNoErrors();
    $group = PageGroup::firstOrFail();
    expect($group->slug)->toBe('products');
    $this->put('/admin/page-groups/'.$group->id, ['group_name' => 'Updated display name', 'description' => 'Updated'])->assertSessionHasNoErrors();
    expect($group->fresh()->slug)->toBe('products');
    $this->get('/admin/page-groups/'.$group->id.'/custom-pages/create')->assertOk();
    $this->delete('/admin/page-groups/'.$group->id)->assertSessionHasNoErrors();
    $this->assertDatabaseMissing('page_groups', ['id' => $group->id]);
});

it('validates group URL conflicts and preserves nonempty group membership', function () {
    $root = customRoot();
    $group = PageGroup::create(['group_name' => 'One', 'slug' => 'one']);
    $page = Page::create(['page_name' => 'Retained', 'slug' => 'retained', 'page_group_id' => $group->id]);
    $this->actingAs($root)->postJson('/admin/page-groups', ['group_name' => 'Other', 'slug' => 'one'])->assertUnprocessable();
    $this->deleteJson('/admin/page-groups/'.$group->id)->assertUnprocessable();
    expect($page->fresh()->page_group_id)->toBe($group->id);
});

it('sanitizes grouped WYSIWYG content and supports publish deactivate and soft deletion', function () {
    $root = customRoot();
    $group = PageGroup::create(['group_name' => 'Guides', 'slug' => 'guides']);
    $this->actingAs($root)->post('/admin/custom-pages', ['page_group_id' => $group->id, 'page_name' => 'Guide', 'page_type' => 'wysiwyg', 'page_content' => '<p><strong>Formatting kept</strong></p><script>inert_not_executed()</script>', 'is_active' => 1])->assertRedirect();
    $page = Page::firstOrFail();
    $this->get('/pages/guides/guide')->assertOk()->assertSee('<strong>Formatting kept</strong>', false)->assertDontSee('inert_not_executed', false);
    $this->get('/page/guide')->assertOk();
    $this->put('/admin/custom-pages/'.$page->id, ['page_name' => 'New display', 'is_active' => 0])->assertRedirect();
    expect($page->fresh()->slug)->toBe('guide');
    $this->get('/pages/guides/guide')->assertNotFound();
    $this->put('/admin/custom-pages/'.$page->id, ['is_active' => 1])->assertRedirect();
    $this->delete('/admin/custom-pages/'.$page->id)->assertRedirect();
    $this->assertSoftDeleted('pages', ['id' => $page->id]);
    expect(DB::table('pages')->where('id', $page->id)->value('is_active'))->toBe(0);
    expect(DB::table('pages')->where('slug', $page->slug)->where('is_active', true)->exists())->toBeFalse();
    $this->get('/page/guide')->assertNotFound();
});

it('prepares private HTML and returns sandboxed documents even on direct asset requests', function () {
    $root = customRoot();
    $this->actingAs($root)->post('/admin/custom-pages', ['page_name' => 'HTML demo', 'page_type' => 'html', 'html_file' => customHtml(), 'is_active' => 1])->assertSessionHasNoErrors();
    $page = Page::firstOrFail();
    expect(app(CustomPageAssets::class)->privatePath($page->file_path))->toBeTrue();
    Storage::disk('local')->assertExists($page->file_path.'/index.html');
    expect(is_dir(public_path($page->file_path)))->toBeFalse();
    $this->get($page->full_url)->assertOk()->assertSee('sandbox="allow-scripts"', false)->assertDontSee('allow-same-origin', false);
    $asset = route('custom.page.asset', ['pageId' => $page->id, 'version' => basename($page->file_path), 'assetPath' => 'index.html']);
    $this->get($asset)->assertOk()->assertHeader('Content-Security-Policy', app(CustomPageAssets::class)->contentPolicy(substr($asset, 0, strrpos($asset, '/') + 1)))->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('Access-Control-Allow-Origin', '*');
    $this->put('/admin/pages/'.$page->id, ['is_active' => 0])->assertRedirect();
    $this->get($asset)->assertNotFound();
});

it('serves ZIP CSS JavaScript images fonts and nested documents through active page routes', function () {
    $root = customRoot();
    $group = PageGroup::create(['group_name' => 'Site', 'slug' => 'site']);
    $entries = ['bundle/index.html' => '<html><body>Site</body></html>', 'bundle/assets/site.css' => 'h1{color:blue}', 'bundle/assets/site.js' => 'document.documentElement.dataset.ready="yes";', 'bundle/assets/icon.svg' => '<svg xmlns="http://www.w3.org/2000/svg"/>', 'bundle/assets/test.woff2' => 'inert test font', 'bundle/other.html' => '<p>Nested page</p>'];
    $this->actingAs($root)->post('/admin/custom-pages', ['page_name' => 'Bundle', 'page_group_id' => $group->id, 'page_type' => 'static', 'static_zip' => customZip($entries), 'is_active' => 1])->assertSessionHasNoErrors();
    $page = Page::firstOrFail();
    foreach (['site.css' => 'text/css; charset=UTF-8', 'site.js' => 'text/javascript; charset=UTF-8', 'icon.svg' => 'image/svg+xml', 'test.woff2' => 'font/woff2'] as $file => $mime) {
        $this->get('/pages/site/bundle/assets/'.$file)->assertOk()->assertHeader('Content-Type', $mime);
    }
    $this->get('/page-assets/'.$page->id.'/other.html')->assertOk()->assertHeader('Content-Security-Policy', app(CustomPageAssets::class)->contentPolicy(url('/page-assets/'.$page->id).'/'));
    $this->get('/custom-pages/'.$page->id.'/index.html')->assertRedirect($page->full_url);
    $this->get('/page-assets/'.$page->id.'/v/not-current/index.html')->assertNotFound();
});

it('rejects unsafe archive paths types duplicates and symlinks without changing published content', function ($entry, $link) {
    $root = customRoot();
    $page = customUploaded($root);
    $before = $page->getRawOriginal();
    $entries = ['index.html' => '<p>Replacement</p>', $entry => 'inert bytes'];
    $this->actingAs($root)->putJson('/admin/custom-pages/'.$page->id, ['page_name' => 'Must not persist', 'page_type' => 'static', 'static_zip' => customZip($entries, $link)])->assertUnprocessable();
    expect($page->fresh()->getRawOriginal())->toBe($before);
    Storage::disk('local')->assertExists($page->file_path.'/index.html');
})->with([
    ['../outside.txt', false], ['/absolute.css', false], ['C:/outside.css', false], ['nested/../../outside.js', false], ['nested\\outside.js', false], ['%2e%2e/file.css', false], ['.htaccess', false], ['server.php', false], ['no-extension', false], ['INDEX.HTML', false], ['link.css', true],
]);

it('rejects malformed missing-index and over-limit archives', function ($case) {
    $root = customRoot();
    $page = customUploaded($root);
    $before = $page->getRawOriginal();
    $file = match ($case) {
        'malformed' => UploadedFile::fake()->createWithContent('bad.zip', 'not a zip'),
        'index' => customZip(['style.css' => 'p{}']),
        'count' => customZip(['index.html' => '<p>Hi</p>', 'one.css' => 'p{}']),
        'file' => customZip(['index.html' => '<p>Hi</p>', 'one.css' => 'p{color:blue}']),
        'expanded' => customZip(['index.html' => '<p>Hi</p>', 'one.css' => 'p{color:blue}']),
        'ratio' => customZip(['index.html' => '<p>Hi</p>', 'one.txt' => str_repeat('a', 10000)]),
    };
    match ($case) {
        'count' => config(['custom-pages.max_entries' => 1]),
        'file' => config(['custom-pages.max_file_bytes' => 8]),
        'expanded' => config(['custom-pages.max_expanded_bytes' => 15]),
        default => null,
    };
    $this->actingAs($root)->putJson('/admin/custom-pages/'.$page->id, ['page_type' => 'static', 'static_zip' => $file])->assertUnprocessable();
    expect($page->fresh()->getRawOriginal())->toBe($before);
})->with(['malformed', 'index', 'count', 'file', 'expanded', 'ratio']);

it('requires a matching file for new or changed upload types and rejects unsupported HTML declarations', function ($content) {
    $root = customRoot();
    $this->actingAs($root)->postJson('/admin/custom-pages', ['page_name' => 'No file', 'page_type' => 'html'])->assertUnprocessable();
    $this->postJson('/admin/custom-pages', ['page_name' => 'Invalid file', 'page_type' => 'html', 'html_file' => customHtml($content)])->assertUnprocessable();
    $this->assertDatabaseCount('pages', 0);
})->with(['<html><base href="https://example.test"></html>', '<html><meta http-equiv="refresh" content="0;url=https://example.test"></html>', '<!DOCTYPE html SYSTEM "https://example.test"><p>Test</p>', "<p>Null\0byte</p>"]);

it('preserves the old page and bytes after a failed storage write', function () {
    $root = customRoot();
    $page = customUploaded($root);
    $disk = Storage::disk('local');
    $old = $disk->get($page->file_path.'/index.html');
    $before = $page->getRawOriginal();
    $failed = Mockery::mock($disk)->makePartial();
    $failed->shouldReceive('put')->andReturn(false);
    Storage::shouldReceive('disk')->with('local')->andReturn($failed);
    $this->actingAs($root)->putJson('/admin/custom-pages/'.$page->id, ['page_name' => 'Not saved', 'page_type' => 'html', 'html_file' => customHtml('<p>Replacement</p>')])->assertUnprocessable();
    expect($page->fresh()->getRawOriginal())->toBe($before);
    expect($disk->get($page->file_path.'/index.html'))->toBe($old);
});

it('commits a verified replacement and rejects the retired version URL', function () {
    $root = customRoot();
    $page = customUploaded($root);
    $old = $page->file_path;
    $this->actingAs($root)->put('/admin/custom-pages/'.$page->id, ['page_type' => 'html', 'html_file' => customHtml('<p>Verified replacement</p>')])->assertSessionHasNoErrors();
    $page->refresh();
    expect($page->file_path)->not->toBe($old);
    expect(Storage::disk('local')->get($page->file_path.'/index.html'))->toBe('<p>Verified replacement</p>');
    $this->get('/page-assets/'.$page->id.'/v/'.basename($old).'/index.html')->assertNotFound();
    $this->get('/page-assets/'.$page->id.'/v/'.basename($page->file_path).'/index.html')->assertOk();
});

it('rolls back prepared files and page references when a late authorization or audit error occurs', function () {
    $root = customRoot();
    $page = customUploaded($root);
    $before = $page->getRawOriginal();
    Page::saved(function (Page $saved) use ($page) {
        if ($saved->id === $page->id) {
            throw new AuthorizationException('Synthetic post-write denial');
        }
    });
    $this->actingAs($root)->putJson('/admin/custom-pages/'.$page->id, ['page_type' => 'html', 'html_file' => customHtml('<p>Never committed</p>')])->assertForbidden();
    expect($page->fresh()->getRawOriginal())->toBe($before);
    expect(Storage::disk('local')->allFiles('custom-pages'))->toBe([$page->file_path.'/index.html']);
});

it('journals interrupted versions and protects referenced and recent directories from cleanup', function () {
    $root = customRoot();
    $page = customUploaded($root);
    $orphan = app(CustomPageAssets::class)->stage(customHtml(), 'html');
    $recent = app(CustomPageAssets::class)->stage(customHtml(), 'html');
    DB::table('custom_page_file_tasks')->where('path', $orphan)->update(['created_at' => now()->subDays(2)]);
    $this->artisan('custom-pages:cleanup')->assertSuccessful();
    Storage::disk('local')->assertExists($orphan.'/index.html');
    $this->artisan('custom-pages:cleanup', ['--apply' => true])->assertSuccessful();
    Storage::disk('local')->assertMissing($orphan.'/index.html');
    Storage::disk('local')->assertExists($recent.'/index.html');
    Storage::disk('local')->assertExists($page->file_path.'/index.html');
});

it('keeps URL history and menu links across intentional page and group renames', function () {
    $root = customRoot();
    $group = PageGroup::create(['group_name' => 'Old group', 'slug' => 'old-group']);
    $page = app(CmsPublishing::class)->page($root, $root->auth_version, null, ['page_name' => 'Old page', 'page_group_id' => $group->id, 'is_active' => true]);
    $menu = Menu::create(['menu_name' => 'Test', 'location_name' => 'header']);
    $item = MenuItem::create(['menu_id' => $menu->id, 'item_name' => 'Page', 'url' => '/page/old-page']);
    $this->actingAs($root)->put('/admin/custom-pages/'.$page->id, ['slug' => 'new-page'])->assertSessionHasNoErrors();
    expect($item->fresh()->url)->toBe('/pages/old-group/new-page');
    $this->get('/page/old-page')->assertRedirect('/pages/old-group/new-page');
    $this->put('/admin/page-groups/'.$group->id, ['group_name' => 'New label', 'slug' => 'new-group'])->assertSessionHasNoErrors();
    $this->get('/pages/old-group/old-page')->assertRedirect('/pages/new-group/new-page');
    expect($item->fresh()->url)->toBe('/pages/new-group/new-page');
    $this->postJson('/admin/custom-pages', ['page_name' => 'Try old URL', 'slug' => 'old-page'])->assertUnprocessable();
    $this->postJson('/admin/custom-pages', ['page_name' => 'Duplicate', 'slug' => 'new-page'])->assertUnprocessable();
});

it('rejects stale edit tokens without changing data or files', function () {
    $root = customRoot();
    $page = customUploaded($root);
    $this->actingAs($root)->putJson('/admin/custom-pages/'.$page->id, ['_content_version' => str_repeat('0', 64), 'page_type' => 'html', 'html_file' => customHtml('<p>Stale</p>')])->assertConflict();
    expect(Storage::disk('local')->allFiles('custom-pages'))->toBe([$page->file_path.'/index.html']);
});

it('denies guest ordinary Viewer and draft-only publication attempts without widening permissions', function () {
    $root = customRoot();
    $page = customUploaded($root);
    $this->get('/admin/page-groups')->assertRedirect('/login');
    $ordinary = User::factory()->create();
    $this->actingAs($ordinary)->get('/admin/page-groups')->assertForbidden();
    $viewer = User::factory()->create();
    app(RbacAdministration::class)->assign($root, $viewer, ['roles' => [Role::findByName('Viewer')->id], 'cms_access' => true, 'is_active' => true]);
    $this->actingAs($viewer->fresh())->get('/admin/page-groups')->assertOk()->assertDontSee('Create page group');
    $this->postJson('/admin/custom-pages', ['page_name' => 'Denied'])->assertForbidden();
    $author = User::factory()->create();
    app(RbacAdministration::class)->assign($root, $author, ['roles' => [Role::findByName('Author')->id], 'cms_access' => true, 'is_active' => true]);
    $this->actingAs($author->fresh())->postJson('/admin/custom-pages', ['page_name' => 'Forbidden publish', 'is_active' => 1])->assertForbidden();
    $this->post('/admin/custom-pages', ['page_name' => 'Author draft'])->assertSessionHasNoErrors();
    expect(Page::where('slug', 'author-draft')->firstOrFail()->is_active)->toBeFalse();
    $this->deleteJson('/admin/custom-pages/'.$page->id)->assertForbidden();
});

it('rechecks revoked authentication during file preparation', function () {
    $root = customRoot();
    $version = $root->auth_version;
    Rbac::mutate(fn () => Rbac::revoke($root->fresh()));
    expect(fn () => app(CmsPublishing::class)->page($root, $version, null, ['page_name' => 'Stale', 'page_type' => 'html'], customHtml()))->toThrow(AuthenticationException::class);
    expect(Storage::disk('local')->allFiles('custom-pages'))->toBeEmpty();
});

it('rejects encoded traversal unknown paths deleted pages and filesystem symlinks', function () {
    $root = customRoot();
    $page = customUploaded($root);
    foreach (['..%2foutside.txt', '%252e%252e%252foutside.txt', 'missing.css', '.htaccess'] as $path) {
        $this->get('/page-assets/'.$page->id.'/'.$path)->assertNotFound();
    }
    $disk = Storage::disk('local');
    $outside = tempnam(sys_get_temp_dir(), 'gc-page-outside-');
    file_put_contents($outside, 'inert external file');
    try {
        symlink($outside, $disk->path($page->file_path.'/linked.css'));
        $this->get('/page-assets/'.$page->id.'/linked.css')->assertNotFound();
    } finally {
        unlink($disk->path($page->file_path.'/linked.css'));
        unlink($outside);
    }
    $page->delete();
    $this->get('/page-assets/'.$page->id.'/index.html')->assertNotFound();
});

it('rolls back page files URL history and fields on a required audit failure', function () {
    $root = customRoot();
    $page = customUploaded($root);
    $before = $page->getRawOriginal();
    DB::unprepared("CREATE TRIGGER custom_page_audit_failure BEFORE INSERT ON security_audit_logs WHEN NEW.action = 'page.updated' BEGIN SELECT RAISE(ABORT, 'synthetic audit rejection'); END");
    try {
        $this->actingAs($root)->putJson('/admin/custom-pages/'.$page->id, ['slug' => 'must-rollback', 'page_type' => 'html', 'html_file' => customHtml('<p>Rollback</p>')])->assertServerError();
    } finally {
        DB::unprepared('DROP TRIGGER custom_page_audit_failure');
    }
    expect($page->fresh()->getRawOriginal())->toBe($before);
    expect(Storage::disk('local')->allFiles('custom-pages'))->toBe([$page->file_path.'/index.html']);
    $this->assertDatabaseCount('custom_page_urls', 0);
});

it('rolls back group renames menu rewrites and redirects on audit failure', function () {
    $root = customRoot();
    $group = PageGroup::create(['group_name' => 'Before', 'slug' => 'before']);
    $page = app(CmsPublishing::class)->page($root, $root->auth_version, null, ['page_name' => 'Child', 'page_group_id' => $group->id, 'is_active' => true]);
    DB::unprepared("CREATE TRIGGER custom_group_audit_failure BEFORE INSERT ON security_audit_logs WHEN NEW.action = 'page-group.updated' BEGIN SELECT RAISE(ABORT, 'synthetic audit rejection'); END");
    try {
        $this->actingAs($root)->putJson('/admin/page-groups/'.$group->id, ['group_name' => 'After', 'slug' => 'after'])->assertServerError();
    } finally {
        DB::unprepared('DROP TRIGGER custom_group_audit_failure');
    }
    expect($group->fresh()->slug)->toBe('before');
    expect($page->fresh()->full_url)->toBe('/pages/before/child');
    $this->assertDatabaseCount('custom_page_urls', 0);
});

it('keeps old bytes through an outer rollback and recovers an unjournaled prepared orphan', function () {
    $root = customRoot();
    $page = customUploaded($root);
    $old = $page->file_path;
    DB::beginTransaction();
    try {
        $updated = app(CmsPublishing::class)->page($root, $root->auth_version, $page->id, ['page_type' => 'html'], customHtml('<p>Outer transaction</p>'));
        $orphan = $updated->file_path;
    } finally {
        DB::rollBack();
    }
    expect($page->fresh()->file_path)->toBe($old);
    Storage::disk('local')->assertExists($old.'/index.html');
    Storage::disk('local')->assertExists($orphan.'/index.html');
    touch(Storage::disk('local')->path($orphan), now()->subDays(2)->timestamp);
    $this->artisan('custom-pages:cleanup', ['--apply' => true])->assertSuccessful();
    Storage::disk('local')->assertMissing($orphan.'/index.html');
    Storage::disk('local')->assertExists($old.'/index.html');
});

it('retains failed retirement cleanup for retry without undoing a successful replacement', function () {
    $root = customRoot();
    $page = customUploaded($root);
    $old = $page->file_path;
    $disk = Storage::disk('local');
    $failed = Mockery::mock($disk)->makePartial();
    $failed->shouldReceive('deleteDirectory')->andReturn(false);
    Storage::shouldReceive('disk')->with('local')->andReturn($failed);
    $this->actingAs($root)->put('/admin/custom-pages/'.$page->id, ['page_type' => 'html', 'html_file' => customHtml('<p>Committed</p>')])->assertRedirect();
    expect($page->fresh()->file_path)->not->toBe($old);
    expect(app(CustomPageAssets::class)->cleanup($old))->toBeFalse();
    $this->assertDatabaseHas('custom_page_file_tasks', ['path' => $old]);
    expect($disk->get($page->fresh()->file_path.'/index.html'))->toBe('<p>Committed</p>');
});

it('prevents a draft-only group editor changing the URL of active content', function () {
    $root = customRoot();
    $group = PageGroup::create(['group_name' => 'Published', 'slug' => 'published']);
    app(CmsPublishing::class)->page($root, $root->auth_version, null, ['page_name' => 'Child', 'page_group_id' => $group->id, 'is_active' => true]);
    $role = app(RbacAdministration::class)->role($root, null, ['name' => 'Group editor', 'permissions' => ['pages.view', 'pages.update']]);
    $actor = User::factory()->create();
    app(RbacAdministration::class)->assign($root->fresh(), $actor, ['roles' => [$role->id], 'cms_access' => true, 'is_active' => true]);
    $this->actingAs($actor->fresh())->putJson('/admin/page-groups/'.$group->id, ['group_name' => 'Changed', 'slug' => 'changed'])->assertForbidden();
    expect($group->fresh()->slug)->toBe('published');
});

it('copies reviewed legacy files privately without changing slugs or deleting originals', function () {
    $root = customRoot();
    $page = Page::create(['page_name' => 'Legacy file', 'slug' => 'legacy-file', 'page_type' => 'html', 'is_active' => true]);
    $page->update(['file_path' => 'custom-pages/'.$page->id]);
    $public = public_path();
    $temporary = sys_get_temp_dir().'/gc-legacy-test-'.Str::uuid();
    File::makeDirectory($temporary.'/custom-pages/'.$page->id, 0755, true);
    file_put_contents($temporary.'/custom-pages/'.$page->id.'/index.html', '<p>Legacy bytes retained</p>');
    $this->app->usePublicPath($temporary);
    try {
        $this->artisan('custom-pages:import-legacy')->assertSuccessful();
        expect($page->fresh()->file_path)->toBe('custom-pages/'.$page->id);
        $this->artisan('custom-pages:import-legacy', ['--apply' => true])->assertFailed();
        $this->artisan('custom-pages:import-legacy', ['--apply' => true, '--reviewed' => true])->assertSuccessful();
        expect($page->fresh()->slug)->toBe('legacy-file');
        expect(Storage::disk('local')->get($page->fresh()->file_path.'/index.html'))->toBe('<p>Legacy bytes retained</p>');
        expect(file_get_contents($temporary.'/custom-pages/'.$page->id.'/index.html'))->toBe('<p>Legacy bytes retained</p>');
    } finally {
        $this->app->usePublicPath($public);
        File::deleteDirectory($temporary);
    }
});

it('deletes a group after its pages are deleted while retaining private bytes and historical URLs', function () {
    $root = customRoot();
    $group = PageGroup::create(['group_name' => 'Removable', 'slug' => 'removable']);
    $page = app(CmsPublishing::class)->page($root, $root->auth_version, null, ['page_name' => 'Retained file', 'page_group_id' => $group->id, 'page_type' => 'html', 'is_active' => true], customHtml());
    $this->actingAs($root)->delete('/admin/custom-pages/'.$page->id)->assertRedirect();
    $this->delete('/admin/page-groups/'.$group->id)->assertSessionHasNoErrors();
    $this->assertDatabaseMissing('page_groups', ['id' => $group->id]);
    $retained = Page::withTrashed()->findOrFail($page->id);
    expect($retained->trashed())->toBeTrue();
    expect($retained->page_group_id)->toBeNull();
    Storage::disk('local')->assertExists($retained->file_path.'/index.html');
    $this->assertDatabaseHas('custom_page_urls', ['path' => '/pages/removable/retained-file', 'page_id' => $page->id]);
    $this->get('/pages/removable/retained-file')->assertNotFound();
});

it('accepts the group edit token rendered with presentation-only page counts', function () {
    $root = customRoot();
    $group = PageGroup::create(['group_name' => 'Counted group', 'slug' => 'counted']);
    $counted = PageGroup::withCount('pages')->findOrFail($group->id);
    $version = CmsPublishing::version($counted);
    expect($version)->toBe(CmsPublishing::version($group->fresh()));
    $this->actingAs($root)->put('/admin/page-groups/'.$group->id, ['group_name' => 'Updated counted group', '_content_version' => $version])->assertSessionHasNoErrors();
    expect($group->fresh()->group_name)->toBe('Updated counted group');
    $this->putJson('/admin/page-groups/'.$group->id, ['group_name' => 'Stale', '_content_version' => $version])->assertConflict();
});

it('rejects an actor revoked while replacement bytes are being prepared', function () {
    $root = customRoot();
    $page = customUploaded($root);
    $before = $page->getRawOriginal();
    $disk = Storage::disk('local');
    $proxy = Mockery::mock($disk)->makePartial();
    $proxy->shouldReceive('put')->andReturnUsing(function ($path, $bytes) use ($disk, $root) {
        $result = $disk->put($path, $bytes);
        Rbac::mutate(fn () => Rbac::revoke($root->fresh()));

        return $result;
    });
    Storage::shouldReceive('disk')->with('local')->andReturn($proxy);
    $this->actingAs($root)->putJson('/admin/custom-pages/'.$page->id, ['page_type' => 'html', 'html_file' => customHtml('<p>Revoked mid-upload</p>')])->assertUnauthorized();
    expect($page->fresh()->getRawOriginal())->toBe($before);
    expect($disk->allFiles('custom-pages'))->toBe([$page->file_path.'/index.html']);
});

it('works with integrated Forms and SEO and the isolated Knowledge Center integration', function () {
    expect(Schema::hasTable('forms'))->toBeTrue();
    expect(Schema::hasTable('seo_settings'))->toBeTrue();
    expect(Schema::hasTable('knowledge_articles'))->toBeTrue();
    expect(Schema::hasColumn('users', 'can_manage_forms'))->toBeFalse();
    expect(Route::has('knowledge.index'))->toBeTrue();
    expect(class_exists(CmsDocument::class))->toBeFalse();
    expect(class_exists(CmsFormBlocks::class))->toBeTrue();
    expect(class_exists(KnowledgeArticle::class))->toBeTrue();
    expect(File::exists(base_path('routes/knowledge.php')))->toBeTrue();
    expect(File::exists(database_path('pending-migrations')))->toBeFalse();
});

it('preserves Editor and Administrator publishing on the grouped upload routes', function (string $role) {
    $root = customRoot();
    $member = User::factory()->create();
    app(RbacAdministration::class)->assign($root, $member, ['roles' => [Role::findByName($role)->id], 'cms_access' => true, 'is_active' => true]);
    $this->actingAs($member->fresh())->post('/admin/page-groups', ['group_name' => 'Publisher group'])->assertSessionHasNoErrors();
    $group = PageGroup::firstOrFail();
    $this->post('/admin/custom-pages', ['page_group_id' => $group->id, 'page_name' => 'Publisher upload', 'page_type' => 'html', 'html_file' => customHtml(), 'is_active' => 1])->assertSessionHasNoErrors();
    $page = Page::firstOrFail();
    $this->get($page->full_url)->assertOk();
    $this->put('/admin/custom-pages/'.$page->id, ['page_name' => 'Updated by publisher'])->assertSessionHasNoErrors();
    expect($page->fresh()->is_active)->toBeTrue();
    expect($page->fresh()->slug)->toBe('publisher-upload');
    $this->delete('/admin/custom-pages/'.$page->id)->assertRedirect();
    $this->delete('/admin/page-groups/'.$group->id)->assertSessionHasNoErrors();
})->with(['Editor', 'Administrator']);

it('rejects encrypted archives without changing the published page', function () {
    $root = customRoot();
    $page = customUploaded($root);
    $before = $page->getRawOriginal();
    $temporary = tempnam(sys_get_temp_dir(), 'gc-encrypted-fixture-');
    $zip = new ZipArchive;
    $zip->open($temporary, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $zip->addFromString('index.html', '<p>Encrypted fixture</p>');
    $zip->setPassword('synthetic-fixture-password');
    expect($zip->setEncryptionName('index.html', ZipArchive::EM_AES_256))->toBeTrue();
    $zip->close();
    $file = UploadedFile::fake()->createWithContent('encrypted.zip', file_get_contents($temporary));
    unlink($temporary);
    $this->actingAs($root)->putJson('/admin/custom-pages/'.$page->id, ['page_type' => 'static', 'static_zip' => $file])->assertUnprocessable();
    expect($page->fresh()->getRawOriginal())->toBe($before);
});

it('refuses destructive custom page schema rollback after the feature is populated', function () {
    $root = customRoot();
    $group = PageGroup::create(['group_name' => 'Retain schema', 'slug' => 'retain-schema']);
    $page = customUploaded($root);
    foreach (['2026_11_18_040632_create_page_groups_table.php', '2026_11_18_040703_add_page_group_and_type_to_pages_table.php', '2026_11_19_400000_stabilize_custom_page_files_and_urls.php'] as $migration) {
        $schema = require database_path('migrations/'.$migration);
        expect(fn () => $schema->down())->toThrow(RuntimeException::class);
    }
    expect($page->fresh()->file_path)->toBe($page->file_path);
    expect($group->fresh()->slug)->toBe('retain-schema');
});

it('uses the corporate chrome for all three modes and reserves the breadcrumb and CTA for rich text', function () {
    $root = customRoot();
    $pages = [
        'wysiwyg' => app(CmsPublishing::class)->page($root, $root->auth_version, null, [
            'page_name' => 'Rich sample', 'page_content' => '<h2>Rich page body</h2>', 'is_active' => true,
        ]),
        'html' => customUploaded($root),
        'static' => app(CmsPublishing::class)->page($root, $root->auth_version, null, [
            'page_name' => 'ZIP sample', 'page_type' => 'static', 'is_active' => true,
        ], null, customZip(['index.html' => '<!doctype html><p>ZIP sample</p>'])),
    ];
    foreach ($pages as $type => $page) {
        $response = $this->get($page->full_url)->assertOk()->assertSee('id="header"', false)->assertSee('id="footer"', false);
        if ($type === 'wysiwyg') {
            $response->assertSee('aria-label="Breadcrumb"', false)->assertSee('class="consult-hero"', false)->assertSee('Rich page body');
        } else {
            $response->assertDontSee('aria-label="Breadcrumb"', false)->assertDontSee('class="consult-hero"', false)
                ->assertSee('class="custom-page-document-layout"', false)->assertSee('data-custom-page-frame', false)
                ->assertDontSee('80vh');
        }
    }
});

it('retains safe rich formatting through save reopen and rendering without widening the shared policy', function () {
    $root = customRoot();
    $markup = <<<'HTML'
<h2 style="text-align:center;font-family:Georgia,serif;font-size:32px;line-height:1.6;color:#204060">Formatted heading</h2>
<p style="padding-left:40px;background-color:#eeeeee"><strong>Bold</strong> <em>Italic</em> <u>Underline</u> <s>Strike</s><br />Second line</p>
<figure class="image"><img src="/img/default-logo.png" alt="Logo" style="float:right" width="200" /><figcaption>Image caption</figcaption></figure>
<ol start="2" style="list-style-type:lower-alpha"><li>Second</li></ol>
<table style="border-collapse:collapse"><tr><th colspan="2" style="text-align:right">Combined</th></tr><tr><td rowspan="2">Cell</td><td>Other</td></tr></table>
<p style="font-size:9000px;line-height:100;position:fixed;background-image:url(/unsafe)" onclick="bad()"><a href="https://example.com/">Public link</a> <a href="javascript:bad()">Unsafe link</a></p>
<script>dangerous()</script>
HTML;

    $this->actingAs($root)->post('/admin/custom-pages', [
        'page_name' => 'Formatted', 'page_content' => $markup, 'content_width' => 'wide', 'is_active' => true,
    ])->assertSessionHasNoErrors();
    $page = Page::where('slug', 'formatted')->firstOrFail();
    foreach (['font-family:Georgia, serif', 'font-size:32px', 'line-height:1.6', 'padding-left:40px', 'float:right', '<figcaption>Image caption</figcaption>', 'colspan="2"', 'rowspan="2"', 'list-style-type:lower-alpha'] as $safe) {
        expect($page->getRawOriginal('page_content'))->toContain($safe);
        $this->get($page->full_url)->assertSee($safe, false);
    }
    expect($page->page_content)->not->toContain('9000px', 'position:fixed', 'background-image:', 'onclick=', 'javascript:', '<script>');
    expect(app(\App\Support\CmsHtml::class)->clean($markup))->not->toContain('font-size:', 'font-family:', 'line-height:');
    $this->get(route('custom.pages.edit', $page))->assertOk()->assertSee('font-size:32px')->assertSee('Image caption');
    $this->get($page->full_url)->assertSee('custom-page-content-outer--wide');
});

it('renders published form and FAQ markers in a draft preview without minting a live submission', function () {
    $root = customRoot();
    CustomForm::create(['title' => 'Embedded contact', 'slug' => 'embedded-contact', 'status' => 'published', 'requires_recaptcha' => false, 'success_message' => 'Thank you']);
    $category = KnowledgeCategory::create(['name' => 'Editor FAQ', 'slug' => 'editor-faq']);
    Faq::create([
        'question' => 'Is it available?', 'slug' => 'is-it-available', 'answer' => '<p>Yes, it is.</p>',
        'category_id' => $category->id, 'status' => 'published', 'published_at' => now()->subMinute(),
    ]);
    $this->actingAs($root)->post('/admin/custom-pages', [
        'page_name' => 'Draft embeds', 'page_content' => '<p>[[form:embedded-contact]]</p><p>[[faq-category:editor-faq]]</p>',
        'after_save' => 'preview',
    ])->assertRedirect(route('custom.pages.preview', Page::where('slug', 'draft-embeds')->sole()));
    $page = Page::where('slug', 'draft-embeds')->sole();
    $this->get($page->full_url)->assertNotFound();
    $this->get(route('custom.pages.preview', $page))->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertHeader('Cache-Control', 'no-store, private')
        ->assertSee('Embedded contact')->assertSee('Is it available?')->assertSee('data-preview="yes"', false)
        ->assertDontSee('name="submission_token"', false)->assertDontSee('action="'.route('forms.submit', 'embedded-contact').'"', false);
    $this->get('/sitemap.xml')->assertDontSee($page->full_url)->assertDontSee('/preview');
    $this->put(route('custom.pages.update', $page), ['is_active' => true])->assertRedirect();
    $this->get($page->full_url)->assertOk()->assertSee('name="submission_token"', false)->assertSee('Is it available?');
});

it('guards and revokes version-bound preview assets for both upload modes', function (string $type) {
    $root = customRoot();
    $draft = app(CmsPublishing::class)->page($root, $root->auth_version, null, ['page_name' => 'Private upload', 'page_type' => $type],
        $type === 'html' ? customHtml('<!doctype html><p>Private fixture</p>') : null,
        $type === 'static' ? customZip(['wrapper/index.html' => '<p>Private fixture</p>', 'wrapper/nested/site.css' => 'p{color:green}']) : null);
    $another = app(CmsPublishing::class)->page($root, $root->auth_version, null, ['page_name' => 'Another draft']);
    $preview = route('custom.pages.preview', $draft);
    $this->get($preview)->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get($preview)->assertForbidden();
    $this->get($draft->full_url)->assertNotFound();
    $this->get('/page-assets/'.$draft->id.'/index.html')->assertNotFound();
    $html = $this->actingAs($root)->get($preview)->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')->getContent();
    expect(preg_match('~src="([^"]+/page-preview-assets/[^"]+)"~', $html, $matches))->toBe(1);
    $asset = $matches[1];
    $response = $this->get($asset)->assertOk()->assertSee('Private fixture')
        ->assertHeader('Referrer-Policy', 'no-referrer')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $policy = $response->headers->get('Content-Security-Policy');
    $prefix = substr($asset, 0, strrpos($asset, '/') + 1);
    $scope = basename(dirname(rtrim($prefix, '/')));
    $tree = url('/page-preview-assets/'.$draft->id.'/'.$scope).'/';
    expect($policy)->toContain("sandbox allow-scripts;", "script-src {$tree} 'unsafe-inline';", "connect-src 'none';", "form-action 'none';")
        ->not->toContain('allow-same-origin', $prefix);
    $wrongScope = str_repeat($scope === str_repeat('a', 32) ? 'b' : 'a', 32);
    $this->get(str_replace('/'.$scope.'/', '/'.$wrongScope.'/', $asset))->assertNotFound();
    if ($type === 'static') {
        $this->get($prefix.'nested/site.css')->assertOk()->assertHeader('Content-Type', 'text/css; charset=UTF-8');
    }
    $this->get(str_replace('/'.$draft->id.'/', '/'.$another->id.'/', $asset))->assertNotFound();
    $this->travel(6)->minutes();
    $this->get($asset)->assertNotFound();
    $this->travelBack();
    $draft->update(['page_name' => 'Edited draft']);
    $this->get($asset)->assertNotFound();
    $issued = app(\App\Services\CustomPagePreview::class)->documentUrl($draft->fresh(), $root, session()->getId());
    $this->get($issued)->assertOk();
    session()->driver()->getHandler()->destroy(session()->getId());
    $this->get($issued)->assertNotFound();
    $this->actingAs($root)->get($preview)->assertOk();
    $issued = app(\App\Services\CustomPagePreview::class)->documentUrl($draft->fresh(), $root, session()->getId());
    $root->forceFill(['auth_version' => Str::uuid()->toString()])->save();
    $this->get($issued)->assertNotFound();
})->with(['html', 'static']);

it('keeps verified upload metadata through metadata-only edits and clears it when retiring the file', function () {
    $root = customRoot();
    $this->actingAs($root)->post('/admin/custom-pages', [
        'page_name' => 'Package details', 'page_type' => 'static', 'static_zip' => customZip([
            'package/index.html' => '<p>Root</p>',
            'package/css/nested/site.css' => 'p{color:black}',
        ]),
    ])->assertSessionHasNoErrors();
    $page = Page::where('slug', 'package-details')->sole();
    $metadata = $page->upload_metadata;
    expect($metadata)->toMatchArray(['original_filename' => 'site.zip', 'entry_file' => 'package/index.html', 'file_count' => 2]);
    expect($metadata['file_size'])->toBeGreaterThan(0);
    $this->get(route('custom.pages.edit', $page))->assertSee('site.zip')->assertSee('package/index.html');
    $this->put(route('custom.pages.update', $page), ['page_name' => 'Different title'])->assertSessionHasNoErrors();
    expect($page->fresh()->upload_metadata)->toBe($metadata);
    $this->putJson(route('custom.pages.update', $page), ['page_type' => 'html'])->assertUnprocessable()->assertJsonValidationErrors('html_file');
    expect($page->fresh()->upload_metadata)->toBe($metadata);
    $this->put(route('custom.pages.update', $page), ['page_type' => 'wysiwyg', 'page_content' => '<p>Text</p>'])->assertSessionHasNoErrors();
    expect($page->fresh()->upload_metadata)->toBeNull();
});

it('adds rendering defaults to a populated table without rewriting legacy page content or identity', function () {
    $migration = require database_path('migrations/2026_11_26_000001_add_rendering_metadata_to_pages.php');
    $migration->down();
    $root = customRoot();
    $group = PageGroup::create(['group_name' => 'Old group', 'slug' => 'old-group']);
    $legacy = Page::create(['page_name' => 'Old content', 'page_group_id' => $group->id, 'page_content' => '<p>Legacy prose</p>', 'is_active' => true]);
    $before = $legacy->getRawOriginal();
    $migration->up();
    expect($legacy->fresh()->getRawOriginal())->toMatchArray($before + ['content_width' => 'contained', 'upload_metadata' => null]);
    $this->actingAs($root)->get($legacy->full_url)->assertOk()->assertSee('Legacy prose');
});
