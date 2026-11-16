<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InsightCategory extends Model
{
    use HasFactory;
    
    protected $table = 'insight_categories';
    protected $guarded = [];

    public function insights()
    {
        return $this->hasMany(Insight::class, 'category_id');
    }
}
