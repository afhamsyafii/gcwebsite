<?php

use App\Models\CompanyDetails;
use App\Models\Insight;
use App\Models\InsightCategory;
use App\Models\InsightTag;
use App\Models\Page;
use App\Models\Role;
use App\Models\User;
use App\Security\Rbac;
use App\Services\CmsPublishing;
use App\Services\RbacAdministration;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

function publishingRoot(): User
{
    CompanyDetails::firstOrCreate(['company_name' => 'Publishing fixtures'], ['brand_name' => 'Gold-Cheers']);
    $user = User::factory()->create();
    Artisan::call('rbac:super-admin', ['user' => $user->id, '--reviewed' => true]);

    return $user->fresh();
}

function publishingMember(User $root, string $role = 'Draft Writer'): User
{
    if ($role === 'Draft Writer' && ! Role::where('name', $role)->exists()) {
        app(RbacAdministration::class)->role($root, null, ['name' => $role, 'permissions' => ['pages.view', 'pages.create', 'pages.update', 'pages.delete', 'insights.view', 'insights.create', 'insights.update', 'insights.delete']]);
    }
    $user = User::factory()->create();
    app(RbacAdministration::class)->assign($root, $user, ['roles' => [Role::findByName($role)->id], 'cms_access' => true, 'is_active' => true]);

    return $user->fresh();
}

function publishingRecord(string $module)
{
    if ($module === 'pages') {
        return Page::create(['page_name' => 'Original page', 'slug' => 'original-page', 'page_content' => '<p>Original</p>', 'is_active' => false]);
    }

    $category = InsightCategory::create(['name' => 'Publishing fixtures']);

    return Insight::create(['uuid' => Str::uuid(), 'category_id' => $category->id, 'title' => 'Original insight', 'slug' => 'original-insight', 'content' => '<p>Original</p>', 'status' => 'draft', 'meta_title' => 'Preserved metadata']);
}

function publishingWrite(User $actor, string $module, $record, array $data)
{
    return app(CmsPublishing::class)->{ $module === 'pages' ? 'page' : 'insight' }($actor, $actor->auth_version, $record->id, $data);
}

function publishingDraft(string $module): array
{
    return $module === 'pages' ? ['is_active' => 0] : ['status' => 'draft'];
}

function publishingLive(string $module): array
{
    return $module === 'pages' ? ['is_active' => 1, 'page_content' => '<p>Approved publication</p>'] : ['status' => 'published', 'content' => '<p>Approved publication</p>'];
}

// The query listener runs after middleware, during validation, before the protected
// mutation. This is an ordering regression, not proof of SQLite row locking.
function publishingInterleave(string $module, callable $operation): Closure
{
    $done = false;
    DB::listen(function (QueryExecuted $event) use ($module, $operation, &$done) {
        $table = $module === 'pages' ? 'pages' : 'insight_categories';
        if (! $done && str_contains($event->sql, 'count(*)') && str_contains($event->sql, $table)) {
            $done = true;
            $operation();
        }
    });

    return function () use (&$done) {
        return $done;
    };
}

function publishingValidatedPayload(string $module, $record): array
{
    return $module === 'pages' ? ['page_name' => 'Pending draft', 'slug' => $record->slug, 'page_content' => '<p>Pending</p>', 'is_active' => 0] : ['title' => 'Pending draft', 'category_id' => $record->category_id, 'content' => '<p>Pending</p>', 'status' => 'draft'];
}

it('allows a draft writer to edit unpublished content', function (string $module) {
    $root = publishingRoot();
    $writer = publishingMember($root);
    $record = publishingRecord($module);
    $this->actingAs($writer)->patchJson('/admin/'.$module.'/'.$record->id, publishingValidatedPayload($module, $record))->assertRedirect();
    expect($module === 'pages' ? $record->fresh()->page_name : $record->fresh()->title)->toBe('Pending draft');
})->with(['pages', 'insights']);

it('rejects a pending draft update after another writer publishes and preserves the committed publication', function (string $module) {
    $root = publishingRoot();
    $writer = publishingMember($root);
    $record = publishingRecord($module);
    $ran = publishingInterleave($module, fn () => publishingWrite($root, $module, $record, publishingLive($module)));
    $this->actingAs($writer)->patchJson('/admin/'.$module.'/'.$record->id, publishingValidatedPayload($module, $record))->assertForbidden();
    expect($ran())->toBeTrue();
    expect($module === 'pages' ? (bool) $record->fresh()->is_active : $record->fresh()->status === 'published')->toBeTrue();
    expect($module === 'pages' ? $record->fresh()->page_content : $record->fresh()->content)->toBe('<p>Approved publication</p>');
    expect($module === 'pages' ? $record->fresh()->page_name : $record->fresh()->title)->toStartWith('Original');
})->with(['pages', 'insights']);

it('denies unpublishing and published deletion without publisher authority', function (string $module) {
    $root = publishingRoot();
    $writer = publishingMember($root);
    $record = publishingRecord($module);
    publishingWrite($root, $module, $record, publishingLive($module));
    $before = $record->fresh()->getRawOriginal();
    $this->actingAs($writer)->patchJson('/admin/'.$module.'/'.$record->id, publishingDraft($module))->assertForbidden();
    $this->deleteJson('/admin/'.$module.'/'.$record->id)->assertForbidden();
    expect($record->fresh()->getRawOriginal())->toBe($before);
})->with(['pages', 'insights']);

it('preserves authorized publication editing and unpublishing workflows', function (string $module, string $role) {
    $root = publishingRoot();
    $publisher = $role === 'Super Admin' ? $root : publishingMember($root, $role);
    $record = publishingRecord($module);
    $this->actingAs($publisher)->patchJson('/admin/'.$module.'/'.$record->id, publishingLive($module))->assertRedirect();
    $publishedAt = $record->fresh()->published_at;
    $slug = $record->slug;
    $this->patchJson('/admin/'.$module.'/'.$record->id, $module === 'pages' ? ['page_name' => 'Renamed'] : ['title' => 'Renamed'])->assertRedirect();
    expect($module === 'pages' ? (bool) $record->fresh()->is_active : $record->fresh()->status === 'published')->toBeTrue();
    expect($record->fresh()->slug)->toBe($slug);
    if ($module === 'insights') {
        expect($record->fresh()->published_at)->toBe($publishedAt);
    }
    $this->patchJson('/admin/'.$module.'/'.$record->id, publishingDraft($module))->assertRedirect();
    expect($module === 'pages' ? (bool) $record->fresh()->is_active : $record->fresh()->status === 'published')->toBeFalse();
})->with(['pages', 'insights'])->with(['Editor', 'Administrator', 'Super Admin']);

it('preserves independently changed fields when a pending partial update resumes', function (string $module) {
    $root = publishingRoot();
    $writer = publishingMember($root);
    $record = publishingRecord($module);
    $ran = publishingInterleave($module, fn () => publishingWrite($root, $module, $record, $module === 'pages' ? ['page_content' => '<p>Other writer</p>'] : ['meta_title' => 'Other writer']));
    $payload = $module === 'pages' ? ['page_name' => 'My rename', 'slug' => $record->slug] : ['title' => 'My rename', 'category_id' => $record->category_id];
    $this->actingAs($writer)->patchJson('/admin/'.$module.'/'.$record->id, $payload)->assertRedirect();
    expect($ran())->toBeTrue();
    expect($module === 'pages' ? $record->fresh()->page_content : $record->fresh()->meta_title)->toBe($module === 'pages' ? '<p>Other writer</p>' : 'Other writer');
    expect($record->fresh()->slug)->toBe($record->slug);
})->with(['pages', 'insights']);

it('returns conflict for a stale form even for a publisher and rolls back all changes', function (string $module) {
    $root = publishingRoot();
    $record = publishingRecord($module);
    $version = CmsPublishing::version($record->fresh());
    publishingWrite($root, $module, $record, publishingLive($module));
    $before = $record->fresh()->getRawOriginal();
    $this->actingAs($root)->patchJson('/admin/'.$module.'/'.$record->id, [...publishingValidatedPayload($module, $record), '_content_version' => $version])->assertConflict();
    expect($record->fresh()->getRawOriginal())->toBe($before);
})->with(['pages', 'insights']);

it('rejects in-flight writes after session revocation or permission removal', function (string $module, string $change) {
    $root = publishingRoot();
    $writer = publishingMember($root);
    $record = publishingRecord($module);
    $before = $record->fresh()->getRawOriginal();
    $ran = publishingInterleave($module, function () use ($root, $writer, $change) {
        if ($change === 'session') {
            Rbac::mutate(fn () => Rbac::revoke($writer->fresh()));
        } else {
            app(RbacAdministration::class)->assign($root, $writer->fresh(), ['roles' => [Role::findByName('Viewer')->id], 'cms_access' => true, 'is_active' => true]);
        }
    });
    $this->actingAs($writer)->patchJson('/admin/'.$module.'/'.$record->id, publishingValidatedPayload($module, $record))->assertUnauthorized();
    expect($ran())->toBeTrue();
    expect($record->fresh()->getRawOriginal())->toBe($before);
})->with(['pages', 'insights'])->with(['session', 'permission']);

it('preserves insight tags metadata and image on sparse edits and supports explicitly clearing tags', function () {
    $root = publishingRoot();
    $record = publishingRecord('insights');
    $tag = InsightTag::create(['name' => 'Preserved']);
    $record->tags()->attach($tag);
    $record->update(['featured_image' => 'insights/existing.png']);
    $version = CmsPublishing::version($record->fresh());
    $this->actingAs($root)->patchJson('/admin/insights/'.$record->id, ['title' => 'Renamed'])->assertRedirect();
    expect($record->fresh()->tags()->pluck('insight_tags.id')->all())->toBe([$tag->id]);
    expect($record->fresh()->meta_title)->toBe('Preserved metadata');
    expect($record->fresh()->featured_image)->toBe('insights/existing.png');
    $this->patchJson('/admin/insights/'.$record->id, ['tags_present' => 1])->assertRedirect();
    expect($record->fresh()->tags()->count())->toBe(0);
    expect(CmsPublishing::version($record->fresh()))->not->toBe($version);
});

it('protects against tag-only form conflicts while ignoring public view-count changes', function () {
    $root = publishingRoot();
    $record = publishingRecord('insights');
    $version = CmsPublishing::version($record->fresh());
    $record->increment('view_count');
    expect(CmsPublishing::version($record->fresh()))->toBe($version);
    $tag = InsightTag::create(['name' => 'Other writer']);
    publishingWrite($root, 'insights', $record, ['tags' => [$tag->id]]);
    $this->actingAs($root)->patchJson('/admin/insights/'.$record->id, ['content' => 'Must not persist', '_content_version' => $version])->assertConflict();
    expect($record->fresh()->content)->toBe('<p>Original</p>');
    expect($record->fresh()->tags()->count())->toBe(1);
});

it('does not store an image on a denied publication race', function () {
    Storage::fake('public');
    $root = publishingRoot();
    $writer = publishingMember($root);
    $record = publishingRecord('insights');
    $ran = publishingInterleave('insights', fn () => publishingWrite($root, 'insights', $record, publishingLive('insights')));
    $this->actingAs($writer)->patch('/admin/insights/'.$record->id, [...publishingValidatedPayload('insights', $record), 'featured_image' => UploadedFile::fake()->createWithContent('safe.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+j6GsAAAAASUVORK5CYII='))])->assertForbidden();
    expect($ran())->toBeTrue();
    expect(Storage::disk('public')->allFiles())->toBe([]);
    expect($record->fresh()->featured_image)->toBeNull();
});

it('keeps default Authors create-only and permits draft creation in both modules', function (string $module) {
    $root = publishingRoot();
    $author = publishingMember($root, 'Author');
    $record = publishingRecord($module);
    $payload = publishingValidatedPayload($module, $record);
    if ($module === 'pages') {
        $payload['slug'] = 'author-created';
    }
    $this->actingAs($author)->postJson('/admin/'.$module, $payload)->assertRedirect();
    $created = $module === 'pages' ? Page::where('slug', 'author-created')->firstOrFail() : Insight::where('title', 'Pending draft')->firstOrFail();
    expect($module === 'pages' ? (bool) $created->is_active : $created->status === 'published')->toBeFalse();
    $this->patchJson('/admin/'.$module.'/'.$created->id, $payload)->assertForbidden();
})->with(['pages', 'insights']);

it('rolls back content and preserves existing media when a late persistence failure occurs', function () {
    Storage::fake('public');
    Storage::disk('public')->put('insights/original.png', 'synthetic original image');
    $root = publishingRoot();
    $record = publishingRecord('insights');
    $record->update(['featured_image' => 'insights/original.png']);
    $before = $record->fresh()->getRawOriginal();
    Insight::saved(function (Insight $saved) use ($record) {
        if ($saved->id === $record->id) {
            throw new AuthorizationException('Synthetic post-write failure');
        }
    });
    $image = UploadedFile::fake()->createWithContent('replacement.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+j6GsAAAAASUVORK5CYII='));
    $this->actingAs($root)->patchJson('/admin/insights/'.$record->id, ['content' => '<p>Should roll back</p>', 'featured_image' => $image])->assertForbidden();
    expect($record->fresh()->getRawOriginal())->toBe($before);
    expect(Storage::disk('public')->allFiles('insights'))->toBe(['insights/original.png']);
});

it('hides published delete controls from draft-only writers', function (string $module) {
    $root = publishingRoot();
    $writer = publishingMember($root);
    $record = publishingRecord($module);
    publishingWrite($root, $module, $record, publishingLive($module));
    $this->actingAs($writer)->get('/admin/'.$module)->assertOk()->assertDontSee('name="_method" value="DELETE"', false);
})->with(['pages', 'insights']);
