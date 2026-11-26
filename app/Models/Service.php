<?php

namespace App\Models;

use App\Support\CmsHtml;
use App\Support\ServiceIcon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Service extends Model
{
    use HasFactory;

    protected $table = 'services';

    protected $guarded = [];

    public function scopeInCatalogueOrder(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function sections(): HasMany
    {
        return $this->hasMany(ServiceSection::class)->orderBy('sort_order')->orderBy('id');
    }

    public function linkedFaqs(): BelongsToMany
    {
        return $this->belongsToMany(Faq::class);
    }

    public function publicFaqs(): Builder
    {
        return Faq::published()->where(function (Builder $query) {
            $query->where('service_id', $this->id)->orWhereIn('id', DB::table('faq_service')
                ->where('service_id', $this->id)->select('faq_id'));
        })->orderBy('sort_order')->orderBy('id');
    }

    protected function serviceIcon(): Attribute
    {
        return Attribute::get(fn ($value) => ServiceIcon::normalize($value) ?? ServiceIcon::DEFAULT);
    }

    protected function serviceContent(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => app(CmsHtml::class)->clean($value),
            set: fn ($value) => app(CmsHtml::class)->clean($value),
        );
    }
}
