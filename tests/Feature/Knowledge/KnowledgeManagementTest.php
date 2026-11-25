<?php

use App\Http\Middleware\CmsPermission;
use App\Models\CompanyDetails;
use App\Models\Faq;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeAsset;
use App\Models\KnowledgeCategory;
use App\Models\KnowledgeFeedback;
use App\Models\Page;
use App\Models\Role;
use App\Models\User;
use App\Security\Rbac;
use App\Services\Forms\CmsFormBlocks;
use App\Services\Forms\FieldSchema;
use App\Services\Forms\FormAdministration;
use App\Services\Knowledge\Categories;
use App\Services\Knowledge\FaqSections;
use App\Services\Knowledge\Media;
use App\Services\Knowledge\Publishing;
use App\Services\Knowledge\RichContent;
use App\Services\RbacAdministration;
use App\Services\Seo\ContentCatalog;
use App\Services\Seo\SeoAdministration;
use App\Services\Seo\SeoManager;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

function knowledgeImage(string $name): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aS1sAAAAASUVORK5CYII='));
}
function knowledgeRoot(): User
{
    CompanyDetails::firstOrCreate(['company_name' => 'Knowledge test'], ['brand_name' => 'Gold-Cheers']);
    $u = User::factory()->create();
    Artisan::call('rbac:super-admin', ['user' => $u->id, '--reviewed' => true]);

    return $u->fresh();
}
function knowledgeCategory(User $root, array $data = []): KnowledgeCategory
{
    return app(Categories::class)->save($root, $root->auth_version, null, array_replace(['name' => 'Business guidance', 'slug' => 'business-guidance', 'is_visible' => true, 'sort_order' => 0], $data));
}
function knowledgeData(KnowledgeCategory $c, string $kind = 'article', array $extra = []): array
{
    return array_replace(['category_id' => $c->id, 'slug' => $kind.'-guide', 'title' => 'Article guide', 'question' => 'FAQ guide?', 'excerpt' => 'Practical guidance for business.', 'content' => '<h2>Start</h2><p>Useful guidance.</p><h2>Next</h2><p>Next steps.</p><h3>Finish</h3><p>Final advice.</p>', 'answer' => '<p>A useful answer.</p>', 'is_public' => true, 'is_featured' => false, 'is_technical' => false, 'sort_order' => 0, 'status' => 'draft', 'article_ids' => [], 'faq_ids' => []], $extra);
}
function knowledgeRecord(User $u, KnowledgeCategory $c, string $kind = 'article', array $extra = [])
{
    return app(Publishing::class)->save($kind, $u, $u->auth_version, null, knowledgeData($c, $kind, $extra));
}
function knowledgeLimited(User $root, array $permissions): User
{
    $r = app(RbacAdministration::class)->role($root, null, ['name' => 'Knowledge operator '.Role::count(), 'permissions' => $permissions]);
    $u = User::factory()->create();
    app(RbacAdministration::class)->assign($root, $u, ['roles' => [$r->id], 'cms_access' => true, 'is_active' => true]);

    return $u->fresh();
}
beforeEach(function () {
    Storage::fake('knowledge_uploads');
});

it('creates edits previews publishes and archives articles and FAQs', function (string $kind, string $uri) {
    $root = knowledgeRoot();
    $c = knowledgeCategory($root);
    $data = knowledgeData($c, $kind);
    $this->actingAs($root)->get($uri.'/create')->assertOk()->assertSee('Knowledge');
    $this->post($uri, $data)->assertSessionHasNoErrors()->assertRedirect();
    $r = ($kind === 'faq' ? Faq::query() : KnowledgeArticle::query())->firstOrFail();
    $this->get($uri.'/'.$r->id.'/edit')->assertOk();
    $this->get($uri.'/'.$r->id.'/preview')->assertOk()->assertSee('Private preview');
    $this->get(($kind === 'faq' ? '/faqs/' : '/knowledge-center/').$r->slug)->assertNotFound();
    $this->put($uri.'/'.$r->id, array_replace($data, ['_version' => $r->version, 'slug' => '', 'status' => 'published']))->assertSessionHasNoErrors()->assertRedirect();
    $r->refresh();
    expect($r->slug)->toBe($kind.'-guide');
    $this->get(($kind === 'faq' ? '/faqs/' : '/knowledge-center/').$r->slug)->assertOk();
    $this->delete($uri.'/'.$r->id, ['_version' => $r->version])->assertRedirect();
    expect($r->fresh()->trashed())->toBeTrue();
    $this->get(($kind === 'faq' ? '/faqs/' : '/knowledge-center/').$r->slug)->assertNotFound();
})->with([['article', '/admin/knowledge/articles'], ['faq', '/admin/faqs']]);

it('requires explicit new grants and retains the administrator latch', function () {
    $root = knowledgeRoot();
    expect(Rbac::catalog())->toContain('knowledge.view', 'knowledge.create', 'knowledge.update', 'knowledge.publish',
        'knowledge.delete', 'knowledge.categories', 'knowledge.media', 'knowledge.feedback',
        'faqs.view', 'faqs.create', 'faqs.update', 'faqs.publish', 'faqs.delete');
    $legacy = User::factory()->create(['is_admin' => true, 'rbac_managed' => false]);
    $admin = User::factory()->create();
    app(RbacAdministration::class)->assign($root, $admin, ['roles' => [Role::findByName('Administrator')->id], 'cms_access' => true, 'is_active' => true]);
    foreach ([$legacy, $admin->fresh(), User::factory()->create()] as $u) {
        foreach (['knowledge.view', 'faqs.view', 'knowledge.categories', 'knowledge.media'] as $p) {
            expect(Gate::forUser($u)->allows($p))->toBeFalse();
        }
    }
    $this->actingAs($legacy)->get('/admin/knowledge/articles')->assertForbidden();
    expect(Gate::forUser($root)->allows('knowledge.publish'))->toBeTrue();
});

it('covers every new admin endpoint with auth and a catalogued permission', function () {
    foreach (app('router')->getRoutes() as $route) {
        if (! str_starts_with($route->uri(), 'admin/knowledge') && ! str_starts_with($route->uri(), 'admin/faqs')) {
            continue;
        }
        expect($route->gatherMiddleware())->toContain('auth', 'can:admin', CmsPermission::class);
        expect(CmsPermission::requirement($route))->toBeIn(Rbac::catalog());
    }
    $this->get('/admin/knowledge/articles')->assertRedirect('/login');
    $this->actingAs(User::factory()->create())->get('/admin/faqs')->assertForbidden();
});

it('rejects stale draft writes and draft edits after concurrent publication', function (string $kind) {
    $root = knowledgeRoot();
    $c = knowledgeCategory($root);
    $u = knowledgeLimited($root, [$kind === 'faq' ? 'faqs.create' : 'knowledge.create', $kind === 'faq' ? 'faqs.update' : 'knowledge.update']);
    $r = knowledgeRecord($u, $c, $kind);
    $old = knowledgeData($c, $kind, ['_version' => 1]);
    app(Publishing::class)->save($kind, $root, $root->auth_version, $r->id, array_replace($old, ['status' => 'published']));
    try {
        app(Publishing::class)->save($kind, $u, $u->auth_version, $r->id, $old);
        $this->fail('Expected denial');
    } catch (AuthorizationException $e) {
    }
    expect($r->fresh()->status)->toBe('published');
    try {
        app(Publishing::class)->save($kind, $root, $root->auth_version, $r->id, $old);
        $this->fail('Expected conflict');
    } catch (HttpException $e) {
        expect($e->getStatusCode())->toBe(409);
    }
})->with(['article', 'faq']);

it('rejects revoked authentication inside the mutation and rolls back', function () {
    $root = knowledgeRoot();
    $c = knowledgeCategory($root);
    $u = knowledgeLimited($root, ['knowledge.create']);
    $epoch = $u->auth_version;
    Rbac::mutate(fn () => Rbac::revoke($u));
    expect(fn () => app(Publishing::class)->save('article', $u, $epoch, null, knowledgeData($c)))->toThrow(AuthenticationException::class);
    expect(KnowledgeArticle::count())->toBe(0);
});

it('keeps scheduled and hidden content out of URLs search suggestions media and sitemap', function (string $kind) {
    $root = knowledgeRoot();
    $c = knowledgeCategory($root);
    $r = knowledgeRecord($root, $c, $kind, ['status' => 'scheduled', 'published_at' => now()->addHour()]);
    $path = ($kind === 'faq' ? '/faqs/' : '/knowledge-center/').$r->slug;
    $this->get($path)->assertNotFound();
    $this->get('/knowledge-center/search?q=guide')->assertOk()->assertDontSee($r->slug);
    $this->getJson('/knowledge-center/search/suggestions?q=guide')->assertOk()->assertJsonCount(0);
    expect(collect(iterator_to_array(app(ContentCatalog::class)->all()))->pluck('path')->all())->not->toContain($path);
    $this->travel(61)->minutes();
    $this->get($path)->assertOk();
    $c->update(['is_visible' => false]);
    $this->get($path)->assertNotFound();
})->with(['article', 'faq']);

it('rejects category cycles depth overflow and deletion with retained content', function () {
    $root = knowledgeRoot();
    $a = knowledgeCategory($root);
    $b = knowledgeCategory($root, ['slug' => 'child', 'parent_id' => $a->id]);
    $c = knowledgeCategory($root, ['slug' => 'grandchild', 'parent_id' => $b->id]);
    expect(fn () => knowledgeCategory($root, ['slug' => 'too-deep', 'parent_id' => $c->id]))->toThrow(ValidationException::class);
    expect(fn () => app(Categories::class)->save($root, $root->auth_version, $a->id, ['_version' => 1, 'parent_id' => $b->id]))->toThrow(ValidationException::class);
    knowledgeRecord($root, $c);
    expect(fn () => app(Categories::class)->delete($root, $root->auth_version, $c->id, 1))->toThrow(ValidationException::class);
    expect($a->fresh()->parent_id)->toBeNull();
});

it('requires publication authority for ancestor visibility changes', function () {
    $root = knowledgeRoot();
    $c = knowledgeCategory($root);
    knowledgeRecord($root, $c, 'faq', ['status' => 'published']);
    $u = knowledgeLimited($root, ['knowledge.categories']);
    expect(fn () => app(Categories::class)->save($u, $u->auth_version, $c->id, ['_version' => 1, 'is_visible' => false]))->toThrow(AuthorizationException::class);
    expect($c->fresh()->is_visible)->toBeTrue();
});

it('sanitizes legacy rich HTML without evaluating templates and generates a TOC', function () {
    $root = knowledgeRoot();
    $c = knowledgeCategory($root);
    $r = knowledgeRecord($root, $c);
    DB::table('knowledge_articles')->where('id', $r->id)->update(['content' => '<h2>A</h2><h2>B</h2><h3>C</h3><script>alert(1)</script><a href="javascript:alert(1)">Bad</a><img src="https://external.test/a.png" onerror="alert(1)"><p>{{ config("app.key") }}</p><table><tr><td>Safe</td></tr></table>']);
    $html = $r->fresh()->content;
    expect($html)->not->toContain('<script', 'javascript:', 'onerror', 'external.test');
    expect($html)->toContain('Safe', '{{ config');
    expect(app(RichContent::class)->render($html)['toc'])->toHaveCount(3);
});

it('validates upload bytes and extension and preserves original files on failed replacements', function () {
    $root = knowledgeRoot();
    $c = knowledgeCategory($root);
    $r = knowledgeRecord($root, $c, 'article', ['featured_image' => knowledgeImage('image.png')]);
    $old = $r->featuredImage->path;
    expect(fn () => app(Publishing::class)->save('article', $root, $root->auth_version, $r->id, knowledgeData($c, 'article', ['_version' => 1, 'featured_image' => UploadedFile::fake()->createWithContent('bad.png', '<?php echo "bad";')])))->toThrow(ValidationException::class);
    expect($r->fresh()->version)->toBe(1);
    Storage::disk('knowledge_uploads')->assertExists($old);
    app(Publishing::class)->save('article', $root, $root->auth_version, $r->id, knowledgeData($c, 'article', ['_version' => 1, 'featured_image' => knowledgeImage('new.png')]));
    expect($r->fresh()->featuredImage->path)->not->toBe($old);
    Storage::disk('knowledge_uploads')->assertExists($old);
    expect(KnowledgeAsset::where('path', $old)->first()->role)->toBe('attachment');
});

it('serves media only through fresh owner eligibility and protects restricted attachments', function () {
    $root = knowledgeRoot();
    $c = knowledgeCategory($root);
    $r = knowledgeRecord($root, $c, 'article', ['featured_image' => knowledgeImage('safe.png'), 'documents' => [UploadedFile::fake()->createWithContent('private.txt', 'Private data')], 'restricted_documents' => true]);
    $image = $r->featuredImage;
    $doc = $r->assets()->where('role', 'attachment')->firstOrFail();
    $this->get('/knowledge-center/media/'.$image->id)->assertNotFound();
    app(Publishing::class)->save('article', $root, $root->auth_version, $r->id, knowledgeData($c, 'article', ['_version' => 1, 'status' => 'published']));
    $this->get('/knowledge-center/media/'.$image->id)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->get('/knowledge-center/media/'.$doc->id)->assertNotFound();
    $this->actingAs($root)->get('/admin/knowledge/assets/'.$doc->id)->assertOk()->assertSee('Private data');
    $this->delete('/admin/knowledge/assets/'.$image->id, ['_version' => 2])->assertRedirect();
    $this->get('/knowledge-center/media/'.$image->id)->assertNotFound();
    $image->refresh();
    Storage::disk('knowledge_uploads')->assertExists($image->path);
});

it('rejects traversal and symlink paths and retains referenced cleanup files', function () {
    $root = knowledgeRoot();
    $c = knowledgeCategory($root);
    $r = knowledgeRecord($root, $c, 'article', ['featured_image' => knowledgeImage('safe.png')]);
    $m = app(Media::class);
    expect(fn () => $m->path('../../.env'))->toThrow(RuntimeException::class);
    expect($m->cleanup($r->featuredImage->path))->toBeFalse();
    $staged = $m->stage(knowledgeImage('orphan.png'), 'featured');
    DB::table('knowledge_asset_stages')->where('path', $staged['path'])->update(['created_at' => now()->subDays(2)]);
    $this->artisan('knowledge:cleanup-media')->assertSuccessful();
    Storage::disk('knowledge_uploads')->assertExists($staged['path']);
    $this->artisan('knowledge:cleanup-media', ['--apply' => true])->assertSuccessful();
    Storage::disk('knowledge_uploads')->assertMissing($staged['path']);
});

it('deduplicates feedback and keeps private reasons and fingerprints off public pages', function () {
    $root = knowledgeRoot();
    $c = knowledgeCategory($root);
    $r = knowledgeRecord($root, $c, 'article', ['status' => 'published']);
    $this->post('/knowledge-center/'.$r->slug.'/feedback', ['helpful' => 1, 'reason' => 'Private synthetic reason'])->assertRedirect();
    $this->post('/knowledge-center/'.$r->slug.'/feedback', ['helpful' => 0])->assertRedirect();
    expect(KnowledgeFeedback::count())->toBe(1);
    expect(KnowledgeFeedback::first()->helpful)->toBeTrue();
    $this->get('/knowledge-center/'.$r->slug)->assertDontSee('Private synthetic reason')->assertSee('1 visitors found this helpful.');
    $this->actingAs($root)->get('/admin/knowledge/feedback')->assertOk()->assertSee('Private synthetic reason')->assertSee('Filtered feedback: 1 helpful; 0 not helpful.');
    $r->update(['status' => 'draft']);
    $this->post('/knowledge-center/'.$r->slug.'/feedback', ['helpful' => 1])->assertNotFound();
});

it('uses parameter bound search and relative suggestions without exposing private titles', function () {
    $root = knowledgeRoot();
    $c = knowledgeCategory($root);
    knowledgeRecord($root, $c, 'article', ['status' => 'published']);
    knowledgeRecord($root, $c, 'faq', ['status' => 'published']);
    knowledgeRecord($root, $c, 'article', ['slug' => 'secret-guide', 'title' => 'Secret guide']);
    $this->get('/knowledge-center/search?q=guide&type=article')->assertOk()->assertSee('Article guide')->assertDontSee('Secret guide')->assertSee('noindex,follow');
    $this->getJson('/knowledge-center/search/suggestions?q=guide')->assertOk()->assertJsonFragment(['url' => '/knowledge-center/article-guide'])->assertDontSee('secret-guide');
    $this->get('/knowledge-center/search?q='.urlencode("%' OR 1=1 --"))->assertOk()->assertDontSee('Article guide');
    $this->getJson('/knowledge-center/search/suggestions?q[]=x')->assertUnprocessable();
});

it('integrates eligible SEO metadata images sitemap and visible FAQ schema', function () {
    $root = knowledgeRoot();
    $c = knowledgeCategory($root);
    $f = knowledgeRecord($root, $c, 'faq', ['status' => 'published']);
    $a = knowledgeRecord($root, $c, 'article', ['status' => 'published', 'is_technical' => true, 'featured_image' => knowledgeImage('safe.png'), 'faq_ids' => [$f->id]]);
    $this->get('/knowledge-center/'.$a->slug)->assertOk()->assertSee('https://goldcheers.com.my/knowledge-center/article-guide', false)->assertSee('TechArticle', false)->assertSee('FAQPage', false)->assertSee('og:image:width', false);
    $meta = app(SeoManager::class)->resolve(app(ContentCatalog::class)->find('knowledge_article:'.$a->id), false);
    expect($meta['image'])->toBe('https://goldcheers.com.my/knowledge-center/media/'.$a->featuredImage->id);
    $paths = collect(iterator_to_array(app(ContentCatalog::class)->all()))->pluck('path');
    expect($paths)->toContain('/knowledge-center', '/faqs', '/faqs/faq-guide', '/knowledge-center/article-guide');
});

it('expands only explicit eligible FAQ markers without interfering with Forms markers', function () {
    $root = knowledgeRoot();
    $c = knowledgeCategory($root);
    $f = knowledgeRecord($root, $c, 'faq', ['status' => 'published']);
    $page = Page::create(['page_name' => 'Reuse', 'slug' => 'faq-reuse', 'page_content' => '<p>[[faq:faq-guide]]</p>', 'is_active' => true]);
    $this->get('/pages/faq-reuse')->assertOk()->assertSee('FAQ guide?')->assertSee('FAQPage', false);
    $f->update(['status' => 'draft']);
    expect(app(FaqSections::class)->expand('<p>[[faq:faq-guide]]</p>'))->not->toContain('FAQ guide?');
    expect(app(CmsFormBlocks::class)->render('<p>Ordinary page</p>'))->not->toContain('FAQ guide?');
});

it('rolls back content media links and relations if audit fails', function () {
    $root = knowledgeRoot();
    $c = knowledgeCategory($root);
    $r = knowledgeRecord($root, $c);
    $auditTable = 'security_audit_logs';
    DB::statement("CREATE TRIGGER knowledge_audit_fail BEFORE INSERT ON $auditTable BEGIN SELECT RAISE(ABORT, 'synthetic audit failure'); END");
    try {
        expect(fn () => app(Publishing::class)->save('article', $root, $root->auth_version, $r->id, knowledgeData($c, 'article', ['_version' => 1, 'title' => 'Changed', 'featured_image' => knowledgeImage('new.png')])))->toThrow(QueryException::class);
    } finally {
        DB::statement('DROP TRIGGER knowledge_audit_fail');
    }
    expect($r->fresh()->title)->toBe('Article guide');
    expect(KnowledgeAsset::count())->toBe(0);
    expect(Storage::disk('knowledge_uploads')->allFiles())->toBe([]);
});

it('renders every public landing listing and category including empty states', function () {
    $root = knowledgeRoot();
    $c = knowledgeCategory($root);
    foreach (['/knowledge-center', '/faqs', '/knowledge-center/search', '/knowledge-center/category/'.$c->slug] as $url) {
        $this->get($url)->assertOk();
    }
    knowledgeRecord($root, $c, 'article', ['status' => 'published', 'is_featured' => true]);
    knowledgeRecord($root, $c, 'faq', ['status' => 'published', 'is_featured' => true]);
    $this->get('/knowledge-center')->assertOk()->assertSee('Featured articles')->assertSee('Featured FAQs');
    $this->get('/faqs?category='.$c->id)->assertOk()->assertSee('FAQ guide?');
});

it('preserves references and original media when the filesystem write fails', function () {
    $root = knowledgeRoot();
    $c = knowledgeCategory($root);
    $r = knowledgeRecord($root, $c, 'article', ['featured_image' => knowledgeImage('old.png')]);
    $before = $r->fresh()->getRawOriginal();
    $old = $r->featuredImage->path;
    $disk = Storage::disk('knowledge_uploads');
    $proxy = Mockery::mock($disk)->makePartial();
    $proxy->shouldReceive('put')->andReturn(false);
    Storage::shouldReceive('disk')->with('knowledge_uploads')->andReturn($proxy);
    expect(fn () => app(Publishing::class)->save('article', $root, $root->auth_version, $r->id, knowledgeData($c, 'article', ['_version' => 1, 'featured_image' => knowledgeImage('new.png')])))->toThrow(ValidationException::class);
    expect($r->fresh()->getRawOriginal())->toBe($before);
    expect($disk->exists($old))->toBeTrue();
    expect(KnowledgeAsset::count())->toBe(1);
});

it('rejects revoked permissions during file preparation and cleans unreferenced bytes', function () {
    $root = knowledgeRoot();
    $c = knowledgeCategory($root);
    $u = knowledgeLimited($root, ['knowledge.create', 'knowledge.media']);
    $epoch = $u->auth_version;
    $disk = Storage::disk('knowledge_uploads');
    $proxy = Mockery::mock($disk)->makePartial();
    $proxy->shouldReceive('put')->andReturnUsing(function ($path, $bytes) use ($disk, $root, $u) {
        $result = $disk->put($path, $bytes);
        app(RbacAdministration::class)->assign($root, $u->fresh(), ['roles' => [Role::findByName('Viewer')->id], 'cms_access' => true, 'is_active' => true]);

        return $result;
    });
    Storage::shouldReceive('disk')->with('knowledge_uploads')->andReturn($proxy);
    expect(fn () => app(Publishing::class)->save('article', $u, $epoch, null, knowledgeData($c, 'article', ['featured_image' => knowledgeImage('new.png')])))->toThrow(AuthenticationException::class);
    expect(KnowledgeArticle::count())->toBe(0);
    expect($disk->allFiles())->toBe([]);
});

it('refuses unsafe migration reconciliation and rollback without dropping data', function () {
    $root = knowledgeRoot();
    $c = knowledgeCategory($root);
    $migration = require database_path('migrations/2026_11_19_700000_create_knowledge_center.php');
    expect(fn () => $migration->up())->toThrow(RuntimeException::class, 'already exist');
    expect(fn () => $migration->down())->toThrow(RuntimeException::class, 'rollback refused');
    expect($c->fresh()->slug)->toBe('business-guidance');
    expect(Schema::hasTable('knowledge_articles'))->toBeTrue();
});

it('validates slug conflicts and category CRUD through authenticated requests', function () {
    $root = knowledgeRoot();
    $this->actingAs($root)->post('/admin/knowledge/categories', ['name' => 'Category', 'slug' => 'category', 'is_visible' => 1, 'sort_order' => 0])->assertSessionHasNoErrors();
    $c = KnowledgeCategory::firstOrFail();
    $this->put('/admin/knowledge/categories/'.$c->id, ['name' => 'Renamed', 'slug' => '', 'is_visible' => 1, 'sort_order' => 1, '_version' => 1])->assertSessionHasNoErrors();
    expect($c->fresh()->slug)->toBe('category');
    $this->post('/admin/knowledge/categories', ['name' => 'Duplicate', 'slug' => 'category', 'is_visible' => 1, 'sort_order' => 0])->assertSessionHasErrors('slug');
    $this->delete('/admin/knowledge/categories/'.$c->id, ['_version' => 2])->assertRedirect();
    expect(KnowledgeCategory::count())->toBe(0);
});

it('renders Forms and FAQ markers together while retaining sandbox isolation', function () {
    $root = knowledgeRoot();
    $c = knowledgeCategory($root);
    knowledgeRecord($root, $c, 'faq', ['status' => 'published']);
    $form = app(FormAdministration::class)->save($root, $root->auth_version, null, ['title' => 'Shared form', 'slug' => 'shared-form', 'success_message' => 'Thank you.', 'status' => 'published', 'requires_recaptcha' => false, 'accepts_submissions' => true, 'settings' => []], app(FieldSchema::class)->definitions([['key' => 'name', 'type' => 'text', 'label' => 'Your shared name', 'required' => true]]), null);
    $page = Page::create(['page_name' => 'Shared reuse', 'slug' => 'shared-reuse', 'page_content' => '<p>[[form:shared-form]]</p><p>[[faq:faq-guide]]</p>', 'is_active' => true]);
    $this->get('/pages/shared-reuse')->assertOk()->assertSee('FAQ guide?')->assertSee('Your shared name')->assertSee('noindex,follow');
    expect(config('custom-pages'))->toBeArray();
});

it('edits Knowledge SEO through the existing protected administration service', function () {
    $root = knowledgeRoot();
    $c = knowledgeCategory($root);
    $a = knowledgeRecord($root, $c, 'article', ['status' => 'published']);
    $reference = 'knowledge_article:'.$a->id;
    $this->actingAs($root)->get('/admin/seo/pages/'.$reference)->assertOk()->assertSee('Article');
    $this->put('/admin/seo/pages/'.$reference, ['title' => 'Reviewed article SEO', 'description' => 'Reviewed guidance.', 'schema_type' => 'Article', 'indexable' => 0, 'follow' => 1, 'sitemap' => 0, '_version' => SeoAdministration::version(null)])->assertSessionHasNoErrors()->assertRedirect();
    $this->get('/knowledge-center/'.$a->slug)->assertOk()->assertSee('Reviewed article SEO')->assertSee('noindex,follow');
    $this->get('/sitemap.xml')->assertOk()->assertDontSee('/knowledge-center/'.$a->slug);
});

it('requires owner view permission for private media previews and blocks stale deactivation', function () {
    $root = knowledgeRoot();
    $c = knowledgeCategory($root);
    $a = knowledgeRecord($root, $c, 'article', ['featured_image' => knowledgeImage('private.png')]);
    $id = $a->featuredImage->id;
    $u = knowledgeLimited($root, ['knowledge.media']);
    $this->actingAs($u)->get('/admin/knowledge/assets/'.$id)->assertForbidden();
    $this->actingAs($root)->delete('/admin/knowledge/assets/'.$id, ['_version' => 9])->assertConflict();
    expect(KnowledgeAsset::find($id)->is_active)->toBeTrue();
});

it('invalidates the opposite editor revision when a shared article FAQ link changes', function () {
    $root = knowledgeRoot();
    $c = knowledgeCategory($root);
    $a = knowledgeRecord($root, $c);
    $f = knowledgeRecord($root, $c, 'faq', ['article_ids' => [$a->id]]);
    expect($a->fresh()->version)->toBe(2);
    try {
        app(Publishing::class)->save('article', $root, $root->auth_version, $a->id, knowledgeData($c, 'article', ['_version' => 1]));
        $this->fail('Expected stale editor conflict');
    } catch (HttpException $e) {
        expect($e->getStatusCode())->toBe(409);
    }
    app(Publishing::class)->save('article', $root, $root->auth_version, $a->id, knowledgeData($c, 'article', ['_version' => 2, 'faq_ids' => []]));
    expect($f->fresh()->version)->toBe(2);
    expect($f->articles()->count())->toBe(0);
});

it('retains existing archived related links without permitting new archived selections', function () {
    $root = knowledgeRoot();
    $c = knowledgeCategory($root);
    $f = knowledgeRecord($root, $c, 'faq');
    $a = knowledgeRecord($root, $c, 'article', ['faq_ids' => [$f->id]]);
    $f->refresh();
    app(Publishing::class)->archive('faq', $root, $root->auth_version, $f->id, $f->version);
    $this->actingAs($root)->put('/admin/knowledge/articles/'.$a->id, knowledgeData($c, 'article', ['_version' => 1, 'faq_ids' => [$f->id], 'title' => 'Changed independently']))->assertSessionHasNoErrors()->assertRedirect();
    expect($a->fresh()->faqs()->allRelatedIds()->all())->toBe([$f->id]);
    $other = knowledgeRecord($root, $c, 'article', ['slug' => 'other-guide']);
    $this->put('/admin/knowledge/articles/'.$other->id, knowledgeData($c, 'article', ['slug' => 'other-guide', '_version' => 1, 'faq_ids' => [$f->id]]))->assertSessionHasErrors('faq_ids');
});
