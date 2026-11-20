<?php

namespace App\Services\Knowledge;

use App\Models\Faq;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class Search
{
    public function results(string $term, ?string $type = null, ?int $category = null, int $perPage = 15)
    {
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term);
        $queries = [];
        foreach (['article', 'faq', 'category'] as $kind) {
            if ($type && $type !== $kind) {
                continue;
            }
            [$model, $title, $summary, $fields] = match ($kind) {
                'article' => [KnowledgeArticle::published(), 'title', 'excerpt', ['title', 'excerpt', 'content', 'keywords']],
                'faq' => [Faq::published(), 'question', 'answer', ['question', 'answer', 'keywords']],
                'category' => [KnowledgeCategory::visible(), 'name', 'description', ['name', 'description']],
            };
            $model->select(['id', 'slug'])->selectRaw("$title as title, $summary as summary, ? as type", [$kind])
                ->selectRaw("CASE WHEN $title = ? THEN 100 WHEN $title LIKE ? ESCAPE '!' THEN 75 WHEN $title LIKE ? ESCAPE '!' THEN 50 ELSE 10 END as relevance", [$term, $escaped.'%', '%'.$escaped.'%']);
            $this->match($model, $fields, $escaped, $kind !== 'category');
            if ($term === '') {
                $model->whereRaw('1 = 0');
            }
            if ($category) {
                $model->where($kind === 'category' ? 'id' : 'category_id', $category);
            }
            $queries[] = $model;
        }
        $query = array_shift($queries);
        foreach ($queries as $next) {
            $query->unionAll($next);
        }

        return DB::query()->fromSub($query, 'knowledge_results')->orderByDesc('relevance')->orderBy('title')->paginate($perPage)->withQueryString();
    }

    public function filter(Builder $query, array $fields, string $term): void
    {
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term);
        $this->match($query, $fields, $escaped, true);
    }

    private function match(Builder $query, array $fields, string $escaped, bool $withCategory): void
    {
        $query->where(function (Builder $query) use ($fields, $escaped, $withCategory) {
            foreach ($fields as $field) {
                $query->orWhereRaw("$field LIKE ? ESCAPE '!'", ['%'.$escaped.'%']);
            }
            if ($withCategory) {
                $query->orWhereHas('category', fn (Builder $category) => $category->whereRaw("name LIKE ? ESCAPE '!'", ['%'.$escaped.'%']));
            }
        });
    }

    public function url(object $result): string
    {
        return route(match ($result->type) {
            'article' => 'knowledge.show', 'faq' => 'faqs.show', default => 'knowledge.category'
        }, $result->slug, absolute: false);
    }
}
