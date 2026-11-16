<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    protected $fillable = [
        'menu_name', 'location_name', 'visibility', 'sort_order'
    ];

    protected $casts = [
        'visibility' => 'boolean',
    ];

    public function items()
    {
        return $this->hasMany(MenuItem::class);
    }
}
