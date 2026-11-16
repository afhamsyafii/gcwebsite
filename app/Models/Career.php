<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Career extends Model
{
    use HasFactory;

    protected $table = 'careers';

    protected $guarded = [];

    public function applications()
    {
        return $this->hasMany(CareerApplication::class);
    }

    const STATUS_OPEN = 'open';
    const STATUS_CLOSED = 'closed';
}
