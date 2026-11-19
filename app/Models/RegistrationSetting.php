<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegistrationSetting extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['values' => 'array'];
}
