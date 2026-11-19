<?php

namespace App\Services\Knowledge;

use App\Models\Faq;
use App\Models\KnowledgeArticle;
use App\Models\SeoEntry;
use App\Models\User;
use App\Services\Seo\MetadataText;
use App\Services\Seo\SeoManager;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class Publishing
{
    public function save(KnowledgeArticle|Faq $record, array $data, User $user): void
    {
        $module = $record instanceof Faq ? 'faq' : 'knowledge';
        if ($record->status === 'published' || $data['status'] === 'published') {
            Gate::forUser($user)->authorize($module.'.publish');
        }
        $field = $record instanceof Faq ? 'answer' : 'content';
        $data[$field] = app(RichContent::class)->sanitize($data[$field]);
        if (MetadataText::plain($data[$field]) === '') {
            throw ValidationException::withMessages([$field => 'Provide readable content after unsafe markup is removed.']);
        }
        $path = ($record instanceof Faq ? '/faqs/' : '/knowledge-center/').$data['slug'];
        $this->validateCanonical($data['seo']['canonical'] ?? null, $path);
        if ($record->id && in_array($record->id, $data['article_ids'] ?? [], false) && $record instanceof KnowledgeArticle) {
            throw ValidationException::withMessages(['article_ids' => 'An article cannot be related to itself.']);
        }
        DB::transaction(function () use ($record, $data, $user) {
            if ($record->exists) {
                $current = $record->newQuery()->whereKey($record->id)->lockForUpdate()->firstOrFail();
                if ($current->status === 'published') {
                    Gate::forUser($user)->authorize($record instanceof Faq ? 'faq.publish' : 'knowledge.publish');
                }
                $record->setRawAttributes($current->getAttributes(), true);
            }
            $relations = app(RelatedContent::class);
            $existingArticles = $record->exists ? ($record instanceof Faq ? $record->articles()->allRelatedIds()->all() : $record->relatedArticles()->allRelatedIds()->all()) : [];
            $relations->validate('article', $data['article_ids'] ?? [], $existingArticles, $user, 'article_ids');
            if ($record instanceof KnowledgeArticle) {
                $relations->validate('faq', $data['faq_ids'] ?? [], $record->exists ? $record->faqs()->allRelatedIds()->all() : [], $user, 'faq_ids');
            } elseif (! empty($data['service_id'])) {
                $relations->validate('service', [$data['service_id']], $record->service_id ? [$record->service_id] : [], $user, 'service_id');
            }
            $record->fill(Arr::only($data, $record->getFillable()));
            if (! $record->author_id) {
                $record->author_id = $user->id;
            }
            $record->editor_id = $user->id;
            if ($record->status === 'published' && ! $record->published_at) {
                $record->published_at = now();
            }
            $record->save();
            if ($record instanceof KnowledgeArticle) {
                $record->relatedArticles()->sync($data['article_ids'] ?? []);
                $record->faqs()->sync($data['faq_ids'] ?? []);
                if (! empty($data['featured_image'])) {
                    app(Media::class)->store($record, $data['featured_image'], 'featured');
                }
                foreach ($data['documents'] ?? [] as $file) {
                    app(Media::class)->store($record, $file, 'attachment');
                }
            } else {
                $record->articles()->sync($data['article_ids'] ?? []);
            }
            if (isset($data['seo'])) {
                $this->saveSeo(($record instanceof Faq ? 'faq:' : 'knowledge_article:').$record->id, $data['seo']);
            }
        });
    }

    public function changeStatus(KnowledgeArticle|Faq $record, array $data): void
    {
        $record->status = $data['status'];
        if ($record->status === 'published') {
            $record->published_at = $data['published_at'] ?? $record->published_at ?? now();
        }
        $record->editor_id = auth()->id();
        $record->save();
    }

    public function saveSeo(string $reference, array $values): void
    {
        foreach (['indexable', 'follow', 'sitemap'] as $key) {
            if (array_key_exists($key, $values)) {
                $values[$key] = (bool) $values[$key];
            }
        }
        SeoEntry::updateOrCreate(['reference' => $reference], ['values' => array_filter($values, fn ($value) => $value !== null && $value !== '')]);
    }

    private function validateCanonical(?string $url, string $path): void
    {
        if ($url && app(SeoManager::class)->canonical($url, $path) !== $url) {
            throw ValidationException::withMessages(['seo.canonical' => 'Use an HTTPS canonical on bestie.com.my without credentials, query, port or fragment.']);
        }
    }
}
