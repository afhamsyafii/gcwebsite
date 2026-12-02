<?php

namespace App\Services;

use App\Models\Insight;
use App\Models\InsightCategory;
use App\Models\InsightTag;
use App\Models\Page;
use App\Models\PageGroup;
use App\Models\User;
use App\Security\Rbac;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

final class CmsPublishing
{
    // Include content and tag membership, not public view counters. Timestamps alone
    // cannot detect two edits in the same second. This token grants no authority.
    public static function version(Model $record): string
    {
        $state = Arr::except($record->getRawOriginal(), ['view_count', 'created_at', 'updated_at']);
        if ($record instanceof PageGroup) {
            unset($state['pages_count']); // withCount is presentation data, not persisted group state.
        }
        if ($record instanceof InsightCategory) {
            unset($state['insights_count']);
        }
        ksort($state);
        if ($record instanceof Insight) {
            $state['tags'] = $record->tags()->orderBy('insight_tags.id')->pluck('insight_tags.id')->map(fn ($id) => (string) $id)->all();
        }

        return hash('sha256', json_encode($state, JSON_THROW_ON_ERROR));
    }

    private function authorize(User $actor, string $version, string $module, string $action): User
    {
        $actor = Rbac::actor($actor, $version);
        Gate::forUser($actor)->authorize('admin');
        Gate::forUser($actor)->authorize("$module.$action");

        return $actor;
    }

    private function check(User $actor, string $module, bool $published, bool $requestedPublished, ?Model $record, array $data): void
    {
        if ($published || $requestedPublished) {
            Gate::forUser($actor)->authorize("$module.publish");
        }
        if ($record && isset($data['_content_version'])) {
            abort_unless(hash_equals(self::version($record), $data['_content_version']), 409, 'Content changed. Reload the edit form before saving.');
        }
    }

    public function page(User $actor, string $version, ?int $id, array $data, ?UploadedFile $html = null, ?UploadedFile $zip = null): Page
    {
        $assets = app(CustomPageAssets::class);
        $prepared = null;
        $uploadMetadata = null;
        $retired = null;
        try {
            if ($html && $zip) {
                throw ValidationException::withMessages(['page_type' => 'Submit only the upload for the selected page type.']);
            }
            if ($html || $zip) {
                $upload = $assets->stageUpload($html ?? $zip, $html ? 'html' : 'static');
                $prepared = $upload['path'];
                $uploadMetadata = $upload['metadata'];
            }
            $page = Rbac::mutate(function () use ($actor, $version, $id, $data, $prepared, $uploadMetadata, $html, $zip, $assets, &$retired) {
                $actor = $this->authorize($actor, $version, 'pages', $id === null ? 'create' : 'update');
                $page = $id === null ? new Page : Page::whereKey($id)->lockForUpdate()->firstOrFail();
                $this->check($actor, 'pages', (bool) $page->is_active, (bool) ($data['is_active'] ?? false), $id === null ? null : $page, $data);
                $oldPaths = $page->exists ? app(CustomPageUrls::class)->paths($page) : [];
                $oldPath = $page->file_path;
                $oldType = $page->page_type ?? 'wysiwyg';
                $fields = Arr::only($data, ['page_group_id', 'page_name', 'slug', 'page_content', 'page_type', 'is_active', 'content_width']);
                if ($id === null) {
                    $fields['is_active'] ??= false;
                    $fields['page_type'] ??= 'wysiwyg';
                    $fields['slug'] = ($fields['slug'] ?? null) ?: Str::slug($fields['page_name']);
                } elseif (array_key_exists('slug', $fields) && ! $fields['slug']) {
                    unset($fields['slug']); // A blank optional slug never renames an existing URL.
                }
                if ($id === null || (isset($fields['slug']) && $fields['slug'] !== $page->slug)) {
                    $slug = $fields['slug'] ?? '';
                    if (strlen($slug) > 120 || ! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug)) {
                        throw ValidationException::withMessages(['slug' => 'Provide a page URL using lowercase letters, numbers and hyphens.']);
                    }
                }
                $type = $fields['page_type'] ?? $oldType;
                if (! in_array($type, ['wysiwyg', 'html', 'static'], true) || ($html && $type !== 'html') || ($zip && $type !== 'static')) {
                    throw ValidationException::withMessages(['page_type' => 'The upload must match the selected page type.']);
                }
                if ($type !== 'wysiwyg') {
                    if (! $prepared && ($id === null || $type !== $oldType || ! $oldPath)) {
                        throw ValidationException::withMessages([$type === 'html' ? 'html_file' : 'static_zip' => 'Provide a valid file for the selected page type.']);
                    }
                    $fields['file_path'] = $prepared ?? $oldPath;
                    $fields['page_content'] = null;
                    $fields['content_width'] = 'contained';
                    if ($prepared) {
                        $fields['upload_metadata'] = $uploadMetadata;
                    }
                } else {
                    $fields['file_path'] = null;
                    $fields['upload_metadata'] = null;
                }
                $page->fill($fields);
                if ($page->page_group_id) {
                    $page->setRelation('group', PageGroup::whereKey($page->page_group_id)->lockForUpdate()->firstOrFail());
                } else {
                    $page->setRelation('group', null);
                }
                app(CustomPageUrls::class)->available($page);
                $page->save();
                if ($oldPaths && $oldPaths !== app(CustomPageUrls::class)->paths($page)) {
                    app(CustomPageUrls::class)->remember($page, $oldPaths);
                }
                if ($prepared) {
                    DB::table('custom_page_file_tasks')->where('path', $prepared)->delete();
                }
                if ($oldPath !== $page->file_path) {
                    $retired = $oldPath;
                    $assets->retire($retired);
                    DB::afterCommit(fn () => $assets->cleanup($retired));
                }
                Rbac::audit($id === null ? 'page.created' : 'page.updated', 'page:'.$page->id, ['type' => $type, 'active' => (bool) $page->is_active], $actor->id);

                return $page;
            });
        } catch (Throwable $error) {
            $assets->cleanup($prepared);
            throw $error;
        }

        return $page;
    }

    public function insight(User $actor, string $version, ?int $id, array $data, ?UploadedFile $image = null): Insight
    {
        $newPath = null;
        try {
            return Rbac::mutate(function () use ($actor, $version, $id, $data, $image, &$newPath) {
                $actor = $this->authorize($actor, $version, 'insights', $id === null ? 'create' : 'update');
                $insight = $id === null ? new Insight : Insight::whereKey($id)->lockForUpdate()->firstOrFail();
                $this->check($actor, 'insights', $insight->status === 'published', ($data['status'] ?? null) === 'published', $id === null ? null : $insight, $data);
                if (isset($data['category_id']) && ! InsightCategory::whereKey($data['category_id'])->lockForUpdate()->first(['id'])) {
                    throw ValidationException::withMessages(['category_id' => 'The selected category no longer exists.']);
                }
                $tagIds = array_values(array_unique($data['tags'] ?? []));
                if ($tagIds && InsightTag::whereKey($tagIds)->orderBy('id')->lockForUpdate()->get(['id'])->count() !== count($tagIds)) {
                    throw ValidationException::withMessages(['tags' => 'A selected tag no longer exists.']);
                }
                $fields = Arr::only($data, ['category_id', 'author', 'title', 'content', 'status', 'meta_title', 'meta_description']);
                if ($id === null) {
                    $fields['uuid'] = (string) Str::uuid();
                    $fields['slug'] = Str::slug($fields['title']);
                    $fields['status'] ??= 'draft';
                }
                // Preserve existing URLs and publication dates on ordinary edits.
                if ($id === null || (isset($fields['status']) && $fields['status'] !== $insight->status)) {
                    $fields['published_at'] = ($fields['status'] ?? null) === 'published' ? now() : null;
                }
                if ($image) {
                    $oldPath = $insight->featured_image;
                    $newPath = $image->store('insights', 'public');
                    if (! $newPath || ! Storage::disk('public')->exists($newPath)) {
                        throw new RuntimeException('Insight image storage failed.');
                    }
                    $fields['featured_image'] = $newPath;
                    DB::afterCommit(fn () => $this->cleanupImage($oldPath));
                }
                $insight->fill($fields)->save();
                if (array_key_exists('tags', $data)) {
                    $insight->tags()->sync($tagIds);
                }

                return $insight;
            });
        } catch (Throwable $e) {
            $this->cleanupImage($newPath);
            throw $e;
        }
    }

    public function delete(User $actor, string $version, string $module, int $id): void
    {
        abort_unless(in_array($module, ['pages', 'insights'], true), 403);
        Rbac::mutate(function () use ($actor, $version, $module, $id) {
            $actor = $this->authorize($actor, $version, $module, 'delete');
            $record = ($module === 'pages' ? Page::query() : Insight::query())->whereKey($id)->lockForUpdate()->firstOrFail();
            $this->check($actor, $module, $module === 'pages' ? (bool) $record->is_active : $record->status === 'published', false, $record, []);
            if ($record instanceof Insight) {
                $path = $record->featured_image;
                $record->tags()->detach();
                DB::afterCommit(fn () => $this->cleanupImage($path));
            }
            if ($record instanceof Page) {
                // Older main did not apply the SoftDeletes scope. Never republish a
                // deleted page if application code is rolled back during recovery.
                $record->forceFill(['is_active' => false])->save();
            }
            $record->delete();
            if ($record instanceof Page) {
                Rbac::audit('page.deleted', 'page:'.$record->id, [], $actor->id);
            }
        });
    }

    private function cleanupImage(?string $path): void
    {
        if (! $path || ! preg_match('#^insights/[a-zA-Z0-9._-]+$#D', $path)) {
            return;
        }
        try {
            if (! Insight::where('featured_image', $path)->exists() && ! Storage::disk('public')->delete($path)) {
                report(new RuntimeException('Insight image cleanup requires retry.'));
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}
