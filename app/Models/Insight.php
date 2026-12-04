<?php

namespace App\Models;

use App\Support\CmsHtml;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;

class Insight extends Model
{
    use HasFactory;

    protected $table = 'insights';

    protected $guarded = [];

    protected $dates = ['published_at'];

    public function publicDate(): ?CarbonInterface
    {
        return $this->published_at ? Date::parse($this->published_at) : $this->created_at;
    }

    public function category()
    {
        return $this->belongsTo(InsightCategory::class, 'category_id');
    }

    public function tags()
    {
        return $this->belongsToMany(InsightTag::class, 'insight_pivot_tags', 'insight_id', 'tag_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        $query->where('status', 'published')->where(fn (Builder $q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->whereNotNull('slug')->where('slug', '!=', '')->whereNotIn('slug', ['.', '..'])->whereRaw('LENGTH(slug) <= 255')
            ->whereRaw("TRIM(title) <> ''")->whereRaw("TRIM(content) <> ''");
        // Portable INSTR checks exclude unsafe legacy path segments on SQLite
        // and MySQL/MariaDB without rewriting historical URLs or using REGEXP.
        foreach (array_unique(array_merge(str_split('%/\\?#<>"\''), array_map('chr', range(0, 32)), [chr(127)])) as $character) {
            $query->whereRaw('INSTR(slug, ?) = 0', [$character]);
        }

        return $query;
    }

    public function incrementViewCount(): bool
    {
        return self::incrementPublishedViewCount($this->id);
    }

    public static function incrementPublishedViewCount(int $id): bool
    {
        // SQL increments are atomic, recheck current eligibility, and do not turn
        // visitor traffic into editorial updated_at / sitemap lastmod changes.
        return self::published()->whereKey($id)->toBase()->increment('view_count') === 1;
    }

    protected function content(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => app(CmsHtml::class)->clean($value),
            set: fn ($value) => app(CmsHtml::class)->clean($value),
        );
    }
}
