<?php

namespace App\Models;

use App\Support\CmsHtml;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Page extends Model
{
    protected $fillable = [
        'page_name', 'slug', 'page_content', 'is_active',
    ];

    // Auto slug generation
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($page) {
            if (! $page->slug) {
                $page->slug = Str::slug($page->page_name);
            }
        });
    }

    protected function pageContent(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => app(CmsHtml::class)->clean($value),
            set: fn ($value) => app(CmsHtml::class)->clean($value),
        );
    }
}
