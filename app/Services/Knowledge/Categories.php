<?php

namespace App\Services\Knowledge;

use App\Models\Faq;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeAsset;
use App\Models\KnowledgeCategory;
use App\Models\User;
use App\Security\Rbac;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class Categories
{
    public function authorizeImpact(User $actor, KnowledgeCategory $category): void
    {
        $ids = [$category->id];
        $all = KnowledgeCategory::orderBy('id')->lockForUpdate()->get();
        for ($i = 0; $i < 3; $i++) {
            foreach ($all as $row) {
                if (in_array($row->parent_id, $ids) && ! in_array($row->id, $ids)) {
                    $ids[] = $row->id;
                }
            }
        }
        if (KnowledgeArticle::whereIn('category_id', $ids)->whereIn('status', ['published', 'scheduled'])->exists()) {
            Gate::forUser($actor)->authorize('knowledge.publish');
        }
        if (Faq::whereIn('category_id', $ids)->whereIn('status', ['published', 'scheduled'])->exists()) {
            Gate::forUser($actor)->authorize('faqs.publish');
        }
    }

    public function save(User $snapshot, string $epoch, ?int $id, array $data): KnowledgeCategory
    {
        $media = app(Media::class);
        $prepared = null;
        try {
            if (! empty($data['featured_image'])) {
                $prepared = $media->stage($data['featured_image'], 'featured');
            }

            return Rbac::mutate(function () use ($snapshot, $epoch, $id, $data, $prepared, $media) {
                $actor = Access::actor($snapshot, $epoch, 'knowledge.categories');
                $c = $id ? KnowledgeCategory::whereKey($id)->lockForUpdate()->firstOrFail() : new KnowledgeCategory;
                if ($id) {
                    abort_unless((int) ($data['_version'] ?? 0) === $c->version, 409, 'Category changed. Reload before saving.');
                    $this->authorizeImpact($actor, $c);
                    $c->version++;
                }
                if ($prepared) {
                    Gate::forUser($actor)->authorize('knowledge.media');
                }
                $c = app(CategoryTree::class)->save($c, Arr::only($data, $c->getFillable()));
                if ($prepared) {
                    $media->attach($c, $prepared);
                }
                Rbac::audit($id ? 'knowledge.category.updated' : 'knowledge.category.created', 'category:'.$c->id, ['visible' => (bool) $c->is_visible], $actor->id);

                return $c;
            });
        } catch (\Throwable $e) {
            if ($prepared) {
                $media->cleanup($prepared['path']);
            }throw $e;
        }
    }

    public function delete(User $snapshot, string $epoch, int $id, int $version): void
    {
        Rbac::mutate(function () use ($snapshot, $epoch, $id, $version) {
            $actor = Access::actor($snapshot, $epoch, 'knowledge.categories');
            $c = KnowledgeCategory::whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless($c->version === $version, 409, 'Category changed. Reload before deleting.');
            if ($c->children()->exists() || $c->articles()->withTrashed()->exists() || $c->faqs()->withTrashed()->exists() || KnowledgeAsset::where('category_id', $id)->exists()) {
                throw ValidationException::withMessages(['category' => 'This category retains children, content or media. Reassign content or hide it instead.']);
            }
            $c->delete();
            Rbac::audit('knowledge.category.deleted', 'category:'.$id, [], $actor->id);
        });
    }
}
