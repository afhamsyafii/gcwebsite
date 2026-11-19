<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KnowledgeAsset extends Model
{
    protected $fillable = ['article_id', 'category_id', 'path', 'original_name', 'mime_type', 'size', 'role', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function article()
    {
        return $this->belongsTo(KnowledgeArticle::class, 'article_id');
    }

    public function category()
    {
        return $this->belongsTo(KnowledgeCategory::class, 'category_id');
    }

    public function isPublic(): bool
    {
        return $this->is_active && ($this->article_id
            ? KnowledgeArticle::published()->whereKey($this->article_id)->exists()
            : KnowledgeCategory::visible()->whereKey($this->category_id)->exists());
    }
}
