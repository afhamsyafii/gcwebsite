<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Contact extends Model
{
    protected $table = 'contacts';

    protected $fillable = [
        'full_name',
        'email',
        'phone',
        'subject',
        'message',
    ];

    public function receipt()
    {
        return $this->hasOne(ContactReceipt::class);
    }
}
