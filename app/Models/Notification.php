<?php

namespace App\Models;

use App\Support\SafeUrls;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $casts = ['is_read' => 'boolean'];

    protected $fillable = [
        'type',
        'title',
        'message',
        'link',
        'is_read',
    ];

    protected function link(): Attribute
    {
        return Attribute::make(get: fn ($value) => SafeUrls::link($value));
    }
}
