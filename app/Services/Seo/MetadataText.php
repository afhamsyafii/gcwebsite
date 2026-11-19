<?php

namespace App\Services\Seo;

use Illuminate\Support\Str;

class MetadataText
{
    public static function plain(?string $value, ?int $limit = null): string
    {
        $value = preg_replace('/<(script|style)\b[^>]*>.*?<\/\1\s*>/is', '', $value ?? '');
        $value = preg_replace('/<\/?(?:p|div|br|li|h[1-6]|section)\b[^>]*>/i', ' ', $value);
        $value = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = trim(preg_replace('/[\s\x{00a0}]+/u', ' ', $value) ?? '');

        return $limit === null ? $value : Str::limit($value, $limit, '');
    }

    public static function first(array $values, int $limit): string
    {
        foreach ($values as $value) {
            $text = self::plain($value, $limit);
            if ($text !== '') {
                return $text;
            }
        }

        return '';
    }
}
