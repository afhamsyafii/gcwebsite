<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactReceipt extends Model
{
    protected $primaryKey = 'submission_key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected $hidden = ['submission_key'];

    public function service()
    {
        return $this->belongsTo(Service::class);
    }
}
