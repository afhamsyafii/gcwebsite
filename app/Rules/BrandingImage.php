<?php

namespace App\Rules;

use App\Services\Branding\Images;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;

final class BrandingImage implements ValidationRule
{
    public function __construct(private string $field) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            if (! $value instanceof UploadedFile) {
                throw new InvalidArgumentException;
            }
            app(Images::class)->validate($value, $this->field);
        } catch (InvalidArgumentException) {
            $fail('Use a complete permitted branding image within the stated format, size and dimension limits.');
        }
    }
}
