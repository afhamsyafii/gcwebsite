<?php

namespace App\Models;

use App\Support\SafeUrls;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompanyDetails extends Model
{
    use HasFactory;

    protected $table = 'company_details';

    /**
     * Mass assignable fields
     */
    protected $fillable = [
        'company_name',
        'brand_name',
        'logo_path',
        'favicon_path',
        'meta_description',
        'meta_keywords',
        'email',
        'phone',
        'address',
        'map_embed',
        'facebook',
        'tiktok',
        'instagram',
        'youtube',
        'operating_hour',
    ];

    protected function facebook(): Attribute
    {
        return Attribute::make(get: fn ($value) => SafeUrls::link($value));
    }

    protected function instagram(): Attribute
    {
        return Attribute::make(get: fn ($value) => SafeUrls::link($value));
    }

    protected function youtube(): Attribute
    {
        return Attribute::make(get: fn ($value) => SafeUrls::link($value));
    }

    protected function tiktok(): Attribute
    {
        return Attribute::make(get: fn ($value) => SafeUrls::link($value));
    }

    protected function mapEmbed(): Attribute
    {
        return Attribute::make(get: fn ($value) => SafeUrls::map($value));
    }
}
