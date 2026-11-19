<?php

use App\Models\Page;
use App\Models\PageGroup;
use App\Models\Role;
use App\Models\SeoEntry;
use App\Models\SeoSetting;
use App\Models\Service;
use App\Models\User;
use App\Security\Rbac;
use App\Services\CmsPublishing;
use App\Services\CustomPageAssets;
use App\Services\RbacAdministration;
use App\Services\Seo\ContentCatalog;
use App\Services\Seo\SeoAdministration;
use App\Services\Seo\SeoManager;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

function seoRoot(): User
{
    $user = User::factory()->create();
    Artisan::call('rbac:super-admin', ['user' => $user->id, '--reviewed' => true]);

    return $user->fresh();
}

function seoGlobal(array $overrides = []): array
{
    return array_replace([
        'site_name' => 'Gold-Cheers', 'canonical_domain' => SeoManager::ORIGIN,
        'default_title' => 'Gold-Cheers corporate solutions', 'default_description' => 'Software and digital solutions for businesses.',
        'organization_name' => 'Gold-Cheers Holding (M) Sdn. Bhd.',
        'default_image' => SeoManager::ORIGIN.'/img/default-logo.png', 'organization_logo' => SeoManager::ORIGIN.'/img/default-logo.png',
        'social_profiles' => 'https://www.linkedin.com/company/gold-cheers',
        'google_verification' => 'synthetic-google-value', 'bing_verification' => 'synthetic-bing-value',
        'indexable' => true, 'follow' => true, 'sitemap_enabled' => true, 'sitemap_size' => 1000,
        '_version' => SeoAdministration::version(SeoSetting::find(1)),
    ], $overrides);
}

function seoPageData(string $ref, array $overrides = []): array
{
    return array_replace(['indexable' => true, 'follow' => true, 'sitemap' => true, '_version' => SeoAdministration::version(SeoEntry::where('reference', $ref)->first())], $overrides);
}

beforeEach(fn () => Storage::fake('local'));

it('renders Gold-Cheers defaults with an empty database without creating company data', function (string $path) {
    $this->get($path)->assertOk()->assertSee('https://goldcheers.com.my', false)->assertDontSee('Bestie')->assertSee('application/ld+json', false);
    expect(DB::table('company_details')->count())->toBe(0);
})->with(['/', '/about-us', '/contact-us', '/services', '/software-solutions']);

it('persists global settings and emits exactly one authoritative metadata set', function () {
    $root = seoRoot();
    $this->actingAs($root)->get('/admin/seo')->assertOk()->assertSee('SEO Management');
    $this->get('/admin/seo/settings')->assertOk();
    $this->put('/admin/seo/settings', seoGlobal())->assertSessionHasNoErrors()->assertRedirect(route('seo.settings'));
    expect(SeoSetting::findOrFail(1)->values['site_name'])->toBe('Gold-Cheers');
    $html = $this->get('/')->assertOk()->assertSee('Gold-Cheers corporate solutions')->assertSee('synthetic-google-value')->assertHeader('X-Robots-Tag', 'index,follow')->getContent();
    expect(substr_count($html, '<title>'))->toBe(1);
    expect(substr_count($html, 'rel="canonical"'))->toBe(1);
    expect(substr_count($html, 'name="description"'))->toBe(1);
    $this->put('/admin/seo/settings', seoGlobal(['default_title' => 'Updated corporate title']))->assertSessionHasNoErrors();
    $this->get('/')->assertSee('Updated corporate title');
    $this->assertDatabaseHas('security_audit_logs', ['action' => 'seo.settings.updated', 'actor_id' => $root->id]);
    $audit = DB::table('security_audit_logs')->where('action', 'seo.settings.updated')->first();
    expect($audit->changes)->not->toContain('synthetic-google-value');
});

it('persists page and Open Graph overrides and permits clearing them', function () {
    $root = seoRoot();
    $this->actingAs($root)->get('/admin/seo/pages/route:about')->assertOk();
    $this->put('/admin/seo/pages/route:about', seoPageData('route:about', ['title' => 'Custom About', 'description' => 'Our business story', 'og_title' => 'Sharing title', 'og_description' => 'Sharing description', 'schema_type' => 'AboutPage']))->assertSessionHasNoErrors();
    $this->get('/about-us')->assertSee('Custom About')->assertSee('Sharing title')->assertSee('Our business story');
    $this->put('/admin/seo/pages/route:about', seoPageData('route:about', ['title' => '']))->assertSessionHasNoErrors();
    $this->get('/about-us')->assertSee('About Us | Gold-Cheers');
});

it('requires current administrator and settings permissions on every SEO endpoint', function (string $kind, int $status) {
    $root = seoRoot();
    $member = User::factory()->create();
    if ($kind === 'Super Admin') {
        $member = $root;
    } elseif (in_array($kind, ['Administrator', 'Editor', 'Author', 'Viewer'])) {
        app(RbacAdministration::class)->assign($root, $member, ['roles' => [Role::findByName($kind)->id], 'cms_access' => true, 'is_active' => true]);
        $member->refresh();
    }
    if ($kind !== 'guest') {
        $this->actingAs($member);
    }
    foreach (['/admin/seo', '/admin/seo/settings', '/admin/seo/pages/route:home'] as $path) {
        $this->get($path)->assertStatus($status);
    }
    foreach (['/admin/seo/settings' => seoGlobal(), '/admin/seo/pages/route:home' => seoPageData('route:home')] as $path => $data) {
        $this->put($path, $data)->assertStatus($status === 200 ? 302 : $status);
    }
    expect(Rbac::catalog())->toHaveCount(66);
    expect(Schema::hasColumn('users', 'can_manage_seo'))->toBeFalse();
})->with([['guest', 302], ['ordinary', 403], ['Viewer', 403], ['Author', 403], ['Editor', 403], ['Administrator', 200], ['Super Admin', 200]]);

it('honors read-only settings access without allowing metadata writes', function () {
    $root = seoRoot();
    $role = Role::findByName('Viewer');
    Rbac::mutate(fn () => $role->givePermissionTo('settings.view'));
    $member = User::factory()->create();
    app(RbacAdministration::class)->assign($root->fresh(), $member, ['roles' => [$role->id], 'cms_access' => true, 'is_active' => true]);
    $this->actingAs($member->fresh())->get('/admin/seo')->assertOk()->assertDontSee('Edit SEO');
    $this->get('/admin/seo/settings')->assertOk()->assertSee('disabled', false);
    $this->get('/admin/seo/pages/route:home')->assertForbidden();
    $this->put('/admin/seo/settings', seoGlobal())->assertForbidden();
});

it('rejects noncorporate malformed and ambiguous canonical URLs', function (string $url) {
    $root = seoRoot();
    $this->actingAs($root)->put('/admin/seo/pages/route:home', seoPageData('route:home', ['canonical' => $url]))->assertSessionHasErrors('canonical');
    expect(SeoEntry::count())->toBe(0);
})->with(['javascript:alert(1)', 'data:text/html,x', 'https://bestie.com.my/', 'https://goldcheers.com.my.evil.test/', 'http://goldcheers.com.my/', 'https://user@goldcheers.com.my/', 'https://goldcheers.com.my:443/', 'https://goldcheers.com.my/?q=1', 'https://goldcheers.com.my/#x', 'https://goldcheers.com.my/a/../b', 'https://goldcheers.com.my/%2e%2e/x', 'https://goldcheers.com.my//evil.test', 'https://goldcheers.com.my/\\evil.test']);

it('uses the approved origin despite untrusted host headers and unsafe legacy values', function () {
    SeoSetting::create(['values' => ['canonical_domain' => 'https://evil.test', 'google_verification' => '"><script>x</script>', 'social_profiles' => ['javascript:x'], 'organization_logo' => 'https://evil.test/logo.png']]);
    SeoEntry::create(['reference' => 'route:home', 'values' => ['canonical' => 'https://evil.test/', 'image' => 'data:image/svg+xml,x', 'schema_type' => 'Unexpected', 'title' => ['invalid']]]);
    $this->withServerVariables(['HTTP_HOST' => 'host-header.test'])->get('/')->assertOk()->assertSee('href="https://goldcheers.com.my/"', false)->assertDontSee('evil.test')->assertDontSee('Unexpected');
});

it('supports approved alternate canonicals without duplicating sitemap URLs', function () {
    $root = seoRoot();
    $this->actingAs($root)->put('/admin/seo/pages/route:about', seoPageData('route:about', ['canonical' => SeoManager::ORIGIN.'/contact-us']))->assertSessionHasNoErrors();
    $this->get('/about-us')->assertSee('href="https://goldcheers.com.my/contact-us"', false);
    $xml = $this->get('/sitemap.xml')->assertOk()->getContent();
    expect($xml)->not->toContain('<loc>https://goldcheers.com.my/about-us</loc>');
    expect(substr_count($xml, '<loc>https://goldcheers.com.my/contact-us</loc>'))->toBe(1);
});

it('excludes drafts deleted empty missing assets and unfinished routes from discovery', function () {
    $group = PageGroup::create(['group_name' => 'Public', 'slug' => 'public']);
    $page = Page::create(['page_name' => 'Published', 'slug' => 'published', 'is_active' => true, 'page_content' => '<p>Visible page</p>', 'page_group_id' => $group->id]);
    Page::create(['page_name' => 'Draft', 'slug' => 'draft', 'is_active' => false, 'page_content' => 'Draft content']);
    Page::create(['page_name' => 'Missing', 'slug' => 'missing', 'is_active' => true, 'page_type' => 'html', 'file_path' => 'custom-pages/missing']);
    Page::create(['page_name' => 'Empty', 'slug' => 'empty', 'is_active' => true]);
    $deleted = Page::create(['page_name' => 'Deleted', 'slug' => 'deleted', 'is_active' => true, 'page_content' => 'Deleted content']);
    $deleted->delete();
    $xml = $this->get('/sitemap.xml')->assertOk()->getContent();
    expect($xml)->toContain('/pages/public/published');
    foreach (['/draft', '/missing', '/empty', '/deleted', '/admin', '/page-assets', '/insights', '/careers', '/knowledge', '/forms'] as $path) {
        expect($xml)->not->toContain($path);
    }
    expect(app(ContentCatalog::class)->find('insight:1'))->toBeNull();
    expect(app(ContentCatalog::class)->find('career:1'))->toBeNull();
    $page->update(['is_active' => false]);
    $this->get('/sitemap.xml')->assertDontSee('/pages/public/published');
});

it('integrates safe metadata around private HTML without changing sandbox headers', function () {
    $root = seoRoot();
    $page = app(CmsPublishing::class)->page($root, $root->auth_version, null, ['page_name' => 'Isolated public document', 'page_type' => 'html', 'is_active' => true], UploadedFile::fake()->createWithContent('index.html', '<html><head><title>Untrusted document title</title></head><body>Uploaded body</body></html>'));
    $this->actingAs($root)->put('/admin/seo/pages/page:'.$page->id, seoPageData('page:'.$page->id, ['title' => 'Trusted corporate wrapper']))->assertSessionHasNoErrors();
    $this->get($page->full_url)->assertOk()->assertSee('Trusted corporate wrapper')->assertSee('sandbox="allow-scripts"', false)->assertDontSee('Untrusted document title');
    $this->get('/page/'.$page->slug)->assertSee('href="https://goldcheers.com.my'.$page->full_url.'"', false);
    $url = route('custom.page.asset', ['pageId' => $page->id, 'version' => basename($page->file_path), 'assetPath' => 'index.html']);
    $this->get($url)->assertOk()->assertHeader('Content-Security-Policy', CustomPageAssets::CSP)->assertHeader('Referrer-Policy', 'no-referrer')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $this->get('/sitemap.xml')->assertSee($page->full_url)->assertDontSee('/page-assets/');
});

it('controls global indexing sitemap availability and paginated discovery without leaks', function () {
    $root = seoRoot();
    $this->actingAs($root)->put('/admin/seo/settings', seoGlobal(['sitemap_size' => 2]))->assertSessionHasNoErrors();
    $this->get('/sitemap.xml')->assertOk()->assertSee('<sitemapindex', false)->assertSee('https://goldcheers.com.my/sitemap-1.xml', false);
    $this->get('/sitemap-1.xml')->assertOk()->assertSee('<urlset', false);
    $this->get('/sitemap-99.xml')->assertNotFound();
    $this->put('/admin/seo/settings', seoGlobal(['indexable' => false]))->assertSessionHasNoErrors();
    $this->get('/')->assertHeader('X-Robots-Tag', 'noindex,follow');
    $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /');
    $this->get('/sitemap.xml')->assertDontSee('<loc>', false);
    $this->put('/admin/seo/settings', seoGlobal(['sitemap_enabled' => false]))->assertSessionHasNoErrors();
    $this->get('/sitemap.xml')->assertNotFound();
    $this->get('/robots.txt')->assertDontSee('Sitemap:');
});

it('applies page robots and sitemap toggles and excludes query variants', function () {
    $root = seoRoot();
    $this->actingAs($root)->put('/admin/seo/pages/route:about', seoPageData('route:about', ['indexable' => false, 'follow' => false, 'sitemap' => false]))->assertSessionHasNoErrors();
    $this->get('/about-us')->assertHeader('X-Robots-Tag', 'noindex,nofollow');
    $this->get('/sitemap.xml')->assertDontSee('https://goldcheers.com.my/about-us', false);
    $this->get('/?search=private')->assertHeader('X-Robots-Tag', 'noindex,follow');
    $this->get('/?utm_source=test')->assertHeader('X-Robots-Tag', 'index,follow');
    $this->get('/robots.txt')->assertSee('Disallow: /admin')->assertSee('Sitemap: https://goldcheers.com.my/sitemap.xml');
});

it('emits valid inert structured data and rejects inappropriate schema types', function () {
    $root = seoRoot();
    $this->actingAs($root)->put('/admin/seo/pages/route:home', seoPageData('route:home', ['title' => 'Gold " & </script><script>synthetic()</script>']))->assertSessionHasNoErrors();
    $html = $this->get('/')->assertOk()->getContent();
    preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $html, $matches);
    $schema = json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
    expect($schema['@context'])->toBe('https://schema.org');
    expect($matches[1])->not->toContain('</script>');
    expect($html)->not->toContain('<script>synthetic()');
    $this->put('/admin/seo/pages/route:home', seoPageData('route:home', ['schema_type' => 'BlogPosting']))->assertSessionHasErrors('schema_type');
});

it('rejects stale edits revocation and audit failure without partially saving', function () {
    $root = seoRoot();
    $data = seoGlobal();
    $this->actingAs($root)->put('/admin/seo/settings', $data)->assertSessionHasNoErrors();
    $this->put('/admin/seo/settings', $data)->assertStatus(409);
    $before = SeoSetting::find(1)->values;
    DB::unprepared("CREATE TRIGGER reject_seo_audit BEFORE INSERT ON security_audit_logs WHEN NEW.action = 'seo.settings.updated' BEGIN SELECT RAISE(ABORT, 'synthetic audit failure'); END");
    $this->put('/admin/seo/settings', seoGlobal(['site_name' => 'Must roll back']))->assertServerError();
    expect(SeoSetting::find(1)->values)->toBe($before);
    DB::unprepared('DROP TRIGGER reject_seo_audit');
    $snapshot = $root->fresh();
    $epoch = $snapshot->auth_version;
    Rbac::mutate(fn () => Rbac::revoke($root->fresh()));
    expect(fn () => app(SeoAdministration::class)->save($snapshot, $epoch, null, $before, SeoAdministration::version(SeoSetting::find(1))))->toThrow(AuthenticationException::class);
});

it('rejects unsafe social images profiles domains and verification markup', function (array $change, string $field) {
    $root = seoRoot();
    $this->actingAs($root)->put('/admin/seo/settings', seoGlobal($change))->assertSessionHasErrors($field);
})->with([
    [['canonical_domain' => 'https://evil.test'], 'canonical_domain'],
    [['default_image' => 'https://evil.test/photo.png'], 'default_image'],
    [['organization_logo' => SeoManager::ORIGIN.'/page-assets/1/private.png'], 'organization_logo'],
    [['social_profiles' => 'javascript:alert(1)'], 'social_profiles'],
    [['google_verification' => '<meta name="bad">'], 'google_verification'],
]);

it('retains existing SEO data and refuses incompatible or destructive migrations', function () {
    $migration = require database_path('migrations/2026_11_19_500000_create_seo_management_tables.php');
    SeoSetting::create(['values' => ['site_name' => 'Retain me']]);
    expect(fn () => $migration->up())->toThrow(RuntimeException::class);
    expect(fn () => $migration->down())->toThrow(RuntimeException::class);
    expect(SeoSetting::find(1)->values['site_name'])->toBe('Retain me');
    expect(Schema::hasTable('seo_entries'))->toBeTrue();
    expect(Schema::hasTable('forms'))->toBeFalse();
    expect(Schema::hasTable('knowledge_articles'))->toBeFalse();
});

it('indexes implemented service detail pages with appropriate Service schema', function () {
    $service = Service::create(['service_slug' => 'digital-consulting', 'service_title' => 'Digital Consulting', 'service_desc' => 'Practical business consulting', 'service_icon' => 'bi bi-star', 'file_path' => '', 'service_content' => '<p>Visible consulting content.</p>']);
    $root = seoRoot();
    $ref = 'service:'.$service->id;
    $this->actingAs($root)->put('/admin/seo/pages/'.$ref, seoPageData($ref, ['schema_type' => 'Service', 'service_type' => 'Technology consulting']))->assertSessionHasNoErrors();
    $this->get('/services/digital-consulting')->assertOk()->assertSee('Digital Consulting | Gold-Cheers')->assertSee('Technology consulting');
    $this->get('/sitemap.xml')->assertSee('https://goldcheers.com.my/services/digital-consulting', false);
    $this->get('/admin/seo?search=digital')->assertOk()->assertSee('Digital Consulting');
});

it('marks placeholder public listings nonindexable without a misleading canonical', function (string $path) {
    $this->get($path)->assertOk()->assertHeader('X-Robots-Tag', 'noindex,nofollow')->assertDontSee('rel="canonical"', false)->assertDontSee('application/ld+json', false);
})->with(['/insights', '/careers']);

it('retains eligible legacy slugs and image-only rich content without renaming records', function () {
    $page = Page::create(['page_name' => 'Legacy gallery', 'slug' => 'legacy_gallery', 'page_content' => '<p><img src="/img/default-logo.png" alt="Gold-Cheers"></p>', 'is_active' => true]);
    expect(app(ContentCatalog::class)->find('page:'.$page->id))->not->toBeNull();
    $this->get('/page/legacy_gallery')->assertOk()->assertSee('href="https://goldcheers.com.my/pages/legacy_gallery"', false);
    $this->get('/sitemap.xml')->assertSee('https://goldcheers.com.my/pages/legacy_gallery', false);
    expect($page->fresh()->slug)->toBe('legacy_gallery');
});
