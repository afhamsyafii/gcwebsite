<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class KnowledgeCategory extends Model
{
    protected $attributes = ['version' => 1, 'is_visible' => true, 'sort_order' => 0];

    protected $fillable = ['name', 'slug', 'description', 'parent_id', 'icon', 'is_visible', 'sort_order'];

    protected function casts(): array
    {
        return ['version' => 'integer', 'is_visible' => 'boolean', 'sort_order' => 'integer'];
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function articles()
    {
        return $this->hasMany(KnowledgeArticle::class, 'category_id');
    }

    public function faqs()
    {
        return $this->hasMany(Faq::class, 'category_id');
    }

    public function image()
    {
        return $this->hasOne(KnowledgeAsset::class, 'category_id')->where('is_active', true)->where('role', 'featured');
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $this->visibleAncestors($query, 3);
    }

    private function visibleAncestors(Builder $query, int $remaining): Builder
    {
        return $query->where('is_visible', true)->where(function (Builder $query) use ($remaining) {
            $query->whereNull('parent_id');
            if ($remaining > 1) {
                $query->orWhereHas('parent', fn (Builder $parent) => $this->visibleAncestors($parent, $remaining - 1));
            }
        });
    }
}
