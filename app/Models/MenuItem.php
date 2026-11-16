<?php

namespace App\Models;

use App\Support\SafeUrls;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class MenuItem extends Model
{
    protected $fillable = [
        'menu_id', 'item_name', 'parent_id', 'sort_order', 'url', 'page_id', 'visibility',
    ];

    public function menu()
    {
        return $this->belongsTo(Menu::class);
    }

    public function children()
    {
        return $this->hasMany(MenuItem::class, 'parent_id');
    }

    public function parent()
    {
        return $this->belongsTo(MenuItem::class, 'parent_id');
    }

    protected function url(): Attribute
    {
        return Attribute::make(get: fn ($value) => SafeUrls::link($value));
    }
}
