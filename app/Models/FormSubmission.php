<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FormSubmission extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['values' => 'array', 'files' => 'array', 'submitted_at' => 'datetime', 'reviewed_at' => 'datetime', 'anonymized_at' => 'datetime', 'anonymization_pending_at' => 'datetime', 'version' => 'integer'];

    public function form()
    {
        return $this->belongsTo(CustomForm::class, 'form_id')->withTrashed();
    }
}
