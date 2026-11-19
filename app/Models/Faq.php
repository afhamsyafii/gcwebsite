<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Faq extends Model
{
    use SoftDeletes;

    protected $fillable = ['category_id', 'service_id', 'question', 'slug', 'answer', 'keywords', 'status', 'is_public', 'is_featured', 'sort_order', 'published_at'];

    protected function casts(): array
    {
        return ['is_public' => 'boolean', 'is_featured' => 'boolean', 'published_at' => 'datetime'];
    }

    public function category()
    {
        return $this->belongsTo(KnowledgeCategory::class, 'category_id');
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function editor()
    {
        return $this->belongsTo(User::class, 'editor_id');
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function articles()
    {
        return $this->belongsToMany(KnowledgeArticle::class, 'knowledge_article_faq', 'faq_id', 'article_id');
    }

    public function feedback()
    {
        return $this->hasMany(KnowledgeFeedback::class, 'faq_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')->where('is_public', true)->whereNotNull('published_at')->where('published_at', '<=', now())
            ->whereHas('category', fn (Builder $category) => $category->visible());
    }
}
