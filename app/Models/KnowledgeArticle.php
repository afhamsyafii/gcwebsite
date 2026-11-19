<?php

namespace App\Models;

use App\Services\Knowledge\RichContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class KnowledgeArticle extends Model
{
    use SoftDeletes;

    protected $attributes = ['status' => 'draft', 'version' => 1, 'is_public' => true, 'is_featured' => false, 'sort_order' => 0];

    protected $fillable = ['category_id', 'title', 'slug', 'excerpt', 'content', 'keywords', 'status', 'is_public', 'is_featured', 'is_technical', 'image_alt', 'sort_order', 'published_at'];

    protected function casts(): array
    {
        return ['version' => 'integer', 'is_public' => 'boolean', 'is_featured' => 'boolean', 'is_technical' => 'boolean', 'published_at' => 'datetime'];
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

    public function relatedArticles()
    {
        return $this->belongsToMany(self::class, 'knowledge_article_related', 'article_id', 'related_id');
    }

    public function faqs()
    {
        return $this->belongsToMany(Faq::class, 'knowledge_article_faq', 'article_id', 'faq_id');
    }

    public function assets()
    {
        return $this->hasMany(KnowledgeAsset::class, 'article_id');
    }

    public function featuredImage()
    {
        return $this->hasOne(KnowledgeAsset::class, 'article_id')->where('is_active', true)->where('role', 'featured');
    }

    public function feedback()
    {
        return $this->hasMany(KnowledgeFeedback::class, 'article_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereIn('status', ['published', 'scheduled'])->where('is_public', true)->whereNotNull('published_at')->where('published_at', '<=', now())
            ->whereHas('category', fn (Builder $category) => $category->visible());
    }

    protected function content(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => app(RichContent::class)->sanitize($value ?? ''),
            set: fn ($value) => app(RichContent::class)->sanitize($value ?? ''),
        );
    }
}
