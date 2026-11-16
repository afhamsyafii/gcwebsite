<?php

namespace App\Rules;

use App\Support\SafeUrls;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class MapEmbed implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! SafeUrls::map($value)) {
            $fail('The :attribute must be an approved HTTPS Google Maps embed URL.');
        }
    }
}
