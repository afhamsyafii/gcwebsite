<?php

namespace App\Models;

use App\Support\SafeUrls;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_name',
        'product_type',
        'product_group',
        'product_desc',
        'product_url',
        'file_path',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function features()
    {
        return $this->hasMany(ProductFeatures::class)
            ->orderBy('sort_order');
    }

    public function pricing()
    {
        return $this->hasMany(ProductPricing::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeActive($query)
    {
        return $query->where('status', true);
    }

    protected function productUrl(): Attribute
    {
        return Attribute::make(get: fn ($value) => SafeUrls::product($value));
    }
}
