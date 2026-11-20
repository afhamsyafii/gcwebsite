<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KnowledgeAsset extends Model
{
    protected $fillable = ['article_id', 'category_id', 'faq_id', 'is_restricted', 'path', 'original_name', 'mime_type', 'size', 'role', 'is_active'];

    protected function casts(): array
    {
        return ['is_restricted' => 'boolean', 'is_active' => 'boolean'];
    }

    public function article()
    {
        return $this->belongsTo(KnowledgeArticle::class, 'article_id');
    }

    public function category()
    {
        return $this->belongsTo(KnowledgeCategory::class, 'category_id');
    }

    public function faq()
    {
        return $this->belongsTo(Faq::class, 'faq_id');
    }

    public function isPublic(): bool
    {
        if (! $this->is_active || $this->is_restricted || count(array_filter([$this->article_id, $this->category_id, $this->faq_id])) !== 1) {
            return false;
        }

        return $this->article_id ? KnowledgeArticle::published()->whereKey($this->article_id)->exists()
            : ($this->faq_id ? Faq::published()->whereKey($this->faq_id)->exists() : KnowledgeCategory::visible()->whereKey($this->category_id)->exists());
    }
}
