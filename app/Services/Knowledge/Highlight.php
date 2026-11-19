<?php

namespace App\Services\Knowledge;

class Highlight
{
    public static function text(?string $text, string $term): string
    {
        if ($term === '') {
            return e($text ?? '');
        }
        $parts = preg_split('/('.preg_quote($term, '/').')/iu', $text ?? '', -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            return e($text ?? '');
        }
        $result = '';
        foreach ($parts as $index => $part) {
            $result .= $index % 2 ? '<mark>'.e($part).'</mark>' : e($part);
        }

        return $result;
    }
}
