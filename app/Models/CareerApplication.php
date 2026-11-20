<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CareerApplication extends Model
{
    use HasFactory;

    protected $table = 'career_applications';

    protected $fillable = [
        'career_id', 'full_name', 'email', 'phone', 'address',
        'resume_path', 'additional_doc_path', 'other', 'start_date', 'status',
    ];

    public function receipt()
    {
        return $this->hasOne(CareerSubmissionReceipt::class, 'application_id');
    }

    public function career()
    {
        return $this->belongsTo(Career::class);
    }

    const STATUS_PENDING = 'pending';

    const STATUS_APPROVED = 'approved';

    const STATUS_REJECTED = 'rejected';

    const STATUS_ON_HOLD = 'on-hold';
}
