<?php

namespace App\Models;

use App\Services\Knowledge\RichContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Faq extends Model
{
    use SoftDeletes;

    protected $attributes = ['status' => 'draft', 'version' => 1, 'is_public' => true, 'is_featured' => false, 'sort_order' => 0];

    protected $fillable = ['category_id', 'service_id', 'question', 'slug', 'answer', 'keywords', 'status', 'is_public', 'is_featured', 'sort_order', 'published_at'];

    protected function casts(): array
    {
        return ['version' => 'integer', 'is_public' => 'boolean', 'is_featured' => 'boolean', 'published_at' => 'datetime'];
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

    public function assets()
    {
        return $this->hasMany(KnowledgeAsset::class, 'faq_id');
    }

    public function feedback()
    {
        return $this->hasMany(KnowledgeFeedback::class, 'faq_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereIn('status', ['published', 'scheduled'])->where('is_public', true)->whereNotNull('published_at')->where('published_at', '<=', now())
            ->whereHas('category', fn (Builder $category) => $category->visible());
    }

    protected function answer(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => app(RichContent::class)->sanitize($value ?? ''),
            set: fn ($value) => app(RichContent::class)->sanitize($value ?? ''),
        );
    }
}
