<?php

namespace App\Models;

use App\Support\SafeUrls;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    protected $table = 'employees';

    protected $fillable = ['employee_name', 'employee_designation', 'employee_twitter', 'employee_instagram', 'employee_facebook', 'file_path', 'sort_order', 'employee_linkedln', 'bio', 'is_public', 'is_leadership', 'publish_linkedin'];

    protected $casts = ['is_public' => 'boolean', 'is_leadership' => 'boolean', 'publish_linkedin' => 'boolean'];

    protected function employeeTwitter(): Attribute
    {
        return Attribute::make(get: fn ($value) => SafeUrls::link($value));
    }

    protected function employeeInstagram(): Attribute
    {
        return Attribute::make(get: fn ($value) => SafeUrls::link($value));
    }

    protected function employeeFacebook(): Attribute
    {
        return Attribute::make(get: fn ($value) => SafeUrls::link($value));
    }

    protected function employeeLinkedln(): Attribute
    {
        return Attribute::make(get: fn ($value) => SafeUrls::link($value));
    }
}
