<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecaptchaSetting extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['secret_key'];

    protected $casts = ['version' => 'integer', 'enabled' => 'boolean', 'public_forms' => 'boolean', 'secret_key' => 'encrypted', 'hostnames' => 'array', 'protected_scopes' => 'array'];
}
