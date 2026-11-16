<?php

namespace App\Models;

use App\Support\CmsHtml;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    use HasFactory;

    protected $table = 'services';

    protected $guarded = [];

    protected function serviceContent(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => app(CmsHtml::class)->clean($value),
            set: fn ($value) => app(CmsHtml::class)->clean($value),
        );
    }
}
