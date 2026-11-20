<?php

namespace App\Services\Knowledge;

use App\Models\Faq;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeCategory;
use App\Models\User;
use App\Security\Rbac;
use App\Services\Seo\MetadataText;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class Publishing
{
    public function save(string $kind, User $snapshot, string $epoch, ?int $id, array $data): KnowledgeArticle|Faq
    {
        $faq = $kind === 'faq';
        $module = $faq ? 'faqs' : 'knowledge';
        $prepared = [];
        $media = app(Media::class);
        try {
            if (! empty($data['featured_image'])) {
                $prepared[] = $media->stage($data['featured_image'], 'featured');
            }
            if (array_sum(array_map(fn ($f) => $f->getSize(), $data['documents'] ?? [])) > 30 * 1024 * 1024) {
                throw ValidationException::withMessages(['documents' => 'Maximum combined documents: 30 MB.']);
            }
            foreach ($data['documents'] ?? [] as $file) {
                $prepared[] = $media->stage($file, 'attachment', (bool) ($data['restricted_documents'] ?? false));
            }

            return Rbac::mutate(function () use ($faq, $module, $snapshot, $epoch, $id, $data, $prepared, $media) {
                $actor = Access::actor($snapshot, $epoch, $module.'.'.($id ? 'update' : 'create'));
                $record = $id ? ($faq ? Faq::query() : KnowledgeArticle::query())->whereKey($id)->lockForUpdate()->firstOrFail() : ($faq ? new Faq : new KnowledgeArticle);
                if (in_array($record->status, ['published', 'scheduled'], true) || in_array($data['status'], ['published', 'scheduled'], true)) {
                    Gate::forUser($actor)->authorize($module.'.publish');
                }
                if ($id) {
                    abort_unless((int) ($data['_version'] ?? 0) === $record->version, 409, 'Content changed. Reload before saving.');
                }
                if ($prepared) {
                    Gate::forUser($actor)->authorize('knowledge.media');
                }
                KnowledgeCategory::whereKey($data['category_id'])->lockForUpdate()->firstOrFail();
                $field = $faq ? 'answer' : 'content';
                $data[$field] = app(RichContent::class)->sanitize($data[$field]);
                if (MetadataText::plain($data[$field]) === '') {
                    throw ValidationException::withMessages([$field => 'Provide readable content after sanitization.']);
                }
                if ($data['status'] === 'scheduled' && empty($data['published_at'])) {
                    throw ValidationException::withMessages(['published_at' => 'A scheduled publication requires a publication time.']);
                }
                if ($data['status'] === 'published' && empty($data['published_at'])) {
                    $data['published_at'] = now();
                }
                $relations = app(RelatedContent::class);
                $articleRelation = $faq ? 'articles' : 'relatedArticles';
                $relations->validate('article', $data['article_ids'] ?? [], $id ? $record->$articleRelation()->allRelatedIds()->all() : [], $actor, 'article_ids');
                if (! $faq) {
                    if ($id && in_array($id, $data['article_ids'] ?? [])) {
                        throw ValidationException::withMessages(['article_ids' => 'An article cannot relate to itself.']);
                    }
                    $relations->validate('faq', $data['faq_ids'] ?? [], $id ? $record->faqs()->allRelatedIds()->all() : [], $actor, 'faq_ids');
                }
                $record->fill(Arr::only($data, $record->getFillable()));
                if (! $record->author_id) {
                    $record->author_id = $actor->id;
                }$record->editor_id = $actor->id;
                if ($id) {
                    $record->version++;
                }$record->save();
                $changedArticles = $record->$articleRelation()->sync($data['article_ids'] ?? []);
                if ($faq) {
                    $this->invalidateRelatedEditors(KnowledgeArticle::class, $changedArticles);
                }
                if (! $faq) {
                    $changedFaqs = $record->faqs()->sync($data['faq_ids'] ?? []);
                    $this->invalidateRelatedEditors(Faq::class, $changedFaqs);
                }
                foreach ($prepared as $asset) {
                    $media->attach($record, $asset);
                }
                Rbac::audit($id ? 'knowledge.updated' : 'knowledge.created', ($faq ? 'faq:' : 'article:').$record->id, ['status' => $record->status, 'version' => $record->version], $actor->id);

                return $record;
            });
        } catch (\Throwable $e) {
            foreach ($prepared as $asset) {
                $media->cleanup($asset['path']);
            }throw $e;
        }
    }

    private function invalidateRelatedEditors(string $model, array $changes): void
    {
        // The shared article/FAQ pivot is editable from either owner. Advance the
        // opposite owner's revision so an already-open form cannot undo this link.
        $ids = array_unique(array_merge($changes['attached'], $changes['detached']));
        if ($ids) {
            $model::withTrashed()->whereKey($ids)->increment('version', 1, ['updated_at' => now()]);
        }
    }

    public function archive(string $kind, User $snapshot, string $epoch, int $id, int $version): void
    {
        Rbac::mutate(function () use ($kind, $snapshot, $epoch, $id, $version) {
            $module = $kind === 'faq' ? 'faqs' : 'knowledge';
            $actor = Access::actor($snapshot, $epoch, $module.'.delete');
            $r = ($kind === 'faq' ? Faq::query() : KnowledgeArticle::query())->whereKey($id)->lockForUpdate()->firstOrFail();
            if (in_array($r->status, ['published', 'scheduled'], true)) {
                Gate::forUser($actor)->authorize($module.'.publish');
            }
            abort_unless($version === $r->version, 409, 'Content changed. Reload before archiving.');
            $r->status = 'archived';
            $r->version++;
            $r->save();
            $r->delete();
            Rbac::audit('knowledge.archived', ($kind === 'faq' ? 'faq:' : 'article:').$id, [], $actor->id);
        });
    }
}
