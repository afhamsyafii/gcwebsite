<?php

namespace App\Support;

final class ServiceIcon
{
    public const DEFAULT = 'bi bi-briefcase';

    private static ?array $icons = null;

    public static function normalize(?string $value): ?string
    {
        if ($value === null || ! preg_match('/^(?:bi[ \t]+)?(bi-[a-z0-9]+(?:-[a-z0-9]+)*)$/D', strtolower(trim($value)), $matches)) {
            return null;
        }

        if (self::$icons === null) {
            // Allow only glyphs that actually ship with the site.
            preg_match_all('/^\.(bi-[a-z0-9-]+)::before\s*\{/m', file_get_contents(public_path('vendor/bootstrap-icons/bootstrap-icons.css')), $selectors);
            self::$icons = array_fill_keys($selectors[1], true);
        }

        return isset(self::$icons[$matches[1]]) ? 'bi '.$matches[1] : null;
    }
}
