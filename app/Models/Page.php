<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Page extends Model
{

    protected $fillable = [
        'page_name','slug','page_content','is_active',
    ];

    // Auto slug generation
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($page) {
            if (!$page->slug) {
                $page->slug = Str::slug($page->page_name);
            }
        });
    }
}