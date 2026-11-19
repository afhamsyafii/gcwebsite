<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeoEntry extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['values' => 'array'];
}
