<?php

namespace App\Support;

final class ContactLinks
{
    public static function email(?string $value): ?string
    {
        return $value && ! preg_match('/[\x00-\x20\x7f]/', $value) && filter_var($value, FILTER_VALIDATE_EMAIL) ? 'mailto:'.rawurlencode($value) : null;
    }

    public static function phone(?string $value): ?string
    {
        return $value && preg_match('/^\+?[0-9 ()-]{5,30}$/D', $value) ? 'tel:'.preg_replace('/[ ()-]/', '', $value) : null;
    }
}
