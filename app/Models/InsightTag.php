<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InsightTag extends Model
{
    protected $table = 'insight_tags';
    protected $guarded = [];

    public function insights()
    {
        return $this->belongsToMany(Insight::class, 'insight_pivot_tags', 'tag_id', 'insight_id');
    }

    public function tags()
    {
        return $this->belongsToMany(
            InsightTag::class,
            'insight_pivot_tags',
            'insight_id',
            'tag_id'
        )->using(InsightPivotTag::class);
    }
}
