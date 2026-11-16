<?php

namespace App\Rules;

use App\Support\SafeUrls;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class SafeLink implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! SafeUrls::link($value)) {
            $fail('The :attribute must be a safe HTTP(S) or relative URL.');
        }
    }
}
