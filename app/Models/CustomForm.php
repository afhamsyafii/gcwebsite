<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CustomForm extends Model
{
    use SoftDeletes;

    protected $table = 'forms';

    protected $attributes = ['status' => 'draft', 'version' => 1, 'submission_count' => 0, 'accepts_submissions' => true, 'requires_recaptcha' => true];

    protected $guarded = ['id', 'submission_count', 'version', 'created_by', 'updated_by'];

    protected $casts = ['settings' => 'array', 'accepts_submissions' => 'boolean', 'requires_recaptcha' => 'boolean', 'starts_at' => 'datetime', 'ends_at' => 'datetime', 'version' => 'integer', 'submission_count' => 'integer'];

    public function fields()
    {
        return $this->hasMany(FormField::class, 'form_id')->orderBy('sort_order');
    }

    public function submissions()
    {
        return $this->hasMany(FormSubmission::class, 'form_id');
    }

    public function available(): bool
    {
        return ! $this->trashed() && $this->status === 'published' && $this->accepts_submissions
            && (! $this->starts_at || $this->starts_at->lte(now()))
            && (! $this->ends_at || $this->ends_at->gt(now()))
            && (! $this->submission_limit || $this->submission_count < $this->submission_limit);
    }
}
