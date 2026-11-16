<?php

namespace App\Models;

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

}
