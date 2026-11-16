<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Insight extends Model
{
    use HasFactory;

    protected $table = 'insights';
    protected $guarded = [];

    protected $dates = ['published_at'];

    public function category()
    {
        return $this->belongsTo(InsightCategory::class, 'category_id');
    }

    public function tags()
    {
        return $this->belongsToMany(InsightTag::class, 'insight_pivot_tags', 'insight_id', 'tag_id');
    }

    public function incrementViewCount()
    {
        $this->increment('view_count');
    }
}
