<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CareerSubmissionReceipt extends Model
{
    protected $primaryKey = 'submission_key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected $hidden = ['submission_key'];
}
