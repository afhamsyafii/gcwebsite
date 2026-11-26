<?php

namespace App\Models;

use App\Support\CmsHtml;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Page extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'page_group_id',
        'page_name',
        'slug',
        'page_content',
        'page_type',
        'file_path',
        'content_width',
        'upload_metadata',
        'is_active',
    ];

    protected $attributes = ['page_type' => 'wysiwyg'];

    protected $casts = [
        'is_active' => 'boolean',
        'upload_metadata' => 'array',
    ];

    // Automatically generate a slug
    protected static function booted(): void
    {
        static::creating(function ($page) {
            if (! $page->slug) {
                $page->slug = Str::slug($page->page_name);
            }
        });
    }

    // Preserve existing HTML sanitization
    protected function pageContent(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => app(CmsHtml::class)->cleanPage($value),
            set: fn ($value) => app(CmsHtml::class)->cleanPage($value),
        );
    }

    // Page belongs to a page group
    public function group(): BelongsTo
    {
        return $this->belongsTo(
            PageGroup::class,
            'page_group_id'
        );
    }

    // Generate page URL
    public function getFullUrlAttribute(): string
    {
        if ($this->group) {
            return '/pages/'
                .$this->group->slug
                .'/'
                .$this->slug;
        }

        return '/pages/'.$this->slug;
    }
}
