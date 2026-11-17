<?php

namespace App\Services;

use App\Models\Insight;
use App\Models\Page;
use App\Models\User;
use App\Security\Rbac;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

final class CmsPublishing
{
    // Include content and tag membership, not public view counters. Timestamps alone
    // cannot detect two edits in the same second. This token grants no authority.
    public static function version(Model $record): string
    {
        $state = Arr::except($record->getRawOriginal(), ['view_count', 'created_at', 'updated_at']);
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

    public function page(User $actor, string $version, ?int $id, array $data): Page
    {
        return Rbac::mutate(function () use ($actor, $version, $id, $data) {
            $actor = $this->authorize($actor, $version, 'pages', $id === null ? 'create' : 'update');
            $page = $id === null ? new Page : Page::whereKey($id)->lockForUpdate()->firstOrFail();
            $this->check($actor, 'pages', (bool) $page->is_active, (bool) ($data['is_active'] ?? false), $id === null ? null : $page, $data);
            $fields = Arr::only($data, ['page_name', 'slug', 'page_content', 'is_active']);
            if ($id === null) {
                $fields['is_active'] ??= false;
                $fields['slug'] = $fields['slug'] ?? Str::slug($fields['page_name']);
            } elseif (array_key_exists('slug', $fields) && ! $fields['slug']) {
                $fields['slug'] = Str::slug($fields['page_name'] ?? $page->page_name);
            }
            $page->fill($fields)->save();

            return $page;
        });
    }

    public function insight(User $actor, string $version, ?int $id, array $data, ?UploadedFile $image = null): Insight
    {
        $newPath = null;
        try {
            return Rbac::mutate(function () use ($actor, $version, $id, $data, $image, &$newPath) {
                $actor = $this->authorize($actor, $version, 'insights', $id === null ? 'create' : 'update');
                $insight = $id === null ? new Insight : Insight::whereKey($id)->lockForUpdate()->firstOrFail();
                $this->check($actor, 'insights', $insight->status === 'published', ($data['status'] ?? null) === 'published', $id === null ? null : $insight, $data);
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
                    $insight->tags()->sync($data['tags'] ?? []);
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
            $record->delete();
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
