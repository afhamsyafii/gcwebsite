<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Accomplishment extends Model
{
    protected $table = 'accomplishments';

    protected $fillable = [
        'accomplishment_name',
        'desc',
        'file_path',
        'award_date',
        'award_by',
        'is_active',
        'sort_order',
    ];
}
