<?php

namespace App\Models;

use App\Support\CmsHtml;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Career extends Model
{
    use HasFactory;

    protected $table = 'careers';

    protected $guarded = [];

    public function scopeOpen(Builder $q): Builder
    {
        $q->where('status', self::STATUS_OPEN)->whereNotNull('slug')->where('slug', '!=', '')->whereNotIn('slug', ['.', '..'])->whereRaw("TRIM(career_title) <> ''");
        foreach (array_unique(array_merge(str_split('%/\\?#<>"\''), array_map('chr', range(0, 32)), [chr(127)])) as $c) {
            $q->whereRaw('INSTR(slug, ?) = 0', [$c]);
        }

        return $q;
    }

    protected function careerDescription(): Attribute
    {
        return Attribute::make(get: fn ($v) => app(CmsHtml::class)->clean($v), set: fn ($v) => app(CmsHtml::class)->clean($v));
    }

    public function applications()
    {
        return $this->hasMany(CareerApplication::class);
    }

    const STATUS_OPEN = 'open';

    const STATUS_CLOSED = 'closed';
}
