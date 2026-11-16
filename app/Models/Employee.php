<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    protected $table = 'employees';

    protected $fillable = ['employee_name', 'employee_designation','employee_twitter','employee_instagram','employee_facebook','file_path', 'sort_order','employee_linkedln'];
}
