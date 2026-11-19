<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PageGroup extends Model
{
    protected $fillable = [
        'group_name',
        'slug',
        'description',
    ];

    public function pages(): HasMany
    {
        return $this->hasMany(
            Page::class,
            'page_group_id'
        );
    }
}
