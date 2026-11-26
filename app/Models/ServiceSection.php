<?php

namespace App\Models;

use App\Support\ServiceIcon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class ServiceSection extends Model
{
    public const KINDS = [
        'capability' => 'Capabilities',
        'benefit' => 'Benefits',
        'process' => 'Delivery Process',
    ];

    protected $fillable = ['kind', 'title', 'description', 'icon', 'sort_order'];

    protected function icon(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => ServiceIcon::normalize($value),
            set: fn (?string $value) => ServiceIcon::normalize($value),
        );
    }
}
