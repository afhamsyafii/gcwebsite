<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class SafeLink implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match('/[\x00-\x20\\\\]/', $value)) {
            $fail('The :attribute must be a safe HTTPS or relative link.');

            return;
        }
        if (str_starts_with($value, '/') && ! str_starts_with($value, '//') || str_starts_with($value, '#')) {
            return;
        }
        if (filter_var($value, FILTER_VALIDATE_URL) && in_array(strtolower(parse_url($value, PHP_URL_SCHEME)), ['https', 'http'], true)) {
            return;
        }
        $fail('The :attribute must be a safe HTTP(S) or relative link.');
    }
}
