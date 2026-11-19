<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FormDelivery extends Model
{
    protected $attributes = ['status' => 'pending', 'dispatch_failures' => 0];

    protected $guarded = ['id'];

    protected $hidden = ['recipient', 'subject', 'message'];

    protected $casts = ['recipient' => 'encrypted', 'subject' => 'encrypted', 'message' => 'encrypted'];
}
