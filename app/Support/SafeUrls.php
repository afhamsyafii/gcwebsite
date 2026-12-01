<?php

namespace App\Support;

final class SafeUrls
{
    public static function link(?string $value): ?string
    {
        if (! $value || preg_match('/[\x00-\x20\x7f\\\\]/', $value)) {
            return null;
        }
        $decoded = $value;
        for ($i = 0; $i < 3; $i++) {
            $decoded = rawurldecode($decoded);
        }
        if (preg_match('/[\x00-\x1f\x7f\\\\]/', $decoded)) {
            return null;
        }
        if (str_starts_with($value, '#')) {
            return $value;
        }
        if (str_starts_with($value, '/') && ! str_starts_with($decoded, '//')) {
            return $value;
        }
        $parts = parse_url($value);
        if (! is_array($parts) || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        return filter_var($value, FILTER_VALIDATE_URL) && in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) ? $value : null;
    }

    public static function external(?string $value): ?string
    {
        $url = self::link($value);

        return $url && preg_match('~^https?://~i', $url) ? $url : null;
    }

    public static function map(?string $value): ?string
    {
        if (! self::link($value)) {
            return null;
        }
        $p = parse_url($value);
        if (($p['scheme'] ?? '') !== 'https' || isset($p['port']) || isset($p['fragment'])) {
            return null;
        }

        return in_array(strtolower($p['host'] ?? ''), ['www.google.com', 'maps.google.com'], true) &&
         preg_match('#^/maps/embed(?:/v1/(?:place|view|directions|search|streetview))?/?$#D', $p['path'] ?? '') ? $value : null;
    }

    public static function product(?string $value): ?string
    {
        if (! $value) {
            return null;
        }
        if (! str_contains($value, ':') && ! str_starts_with($value, '/') && ! str_starts_with($value, '#')) {
            $value = 'https://'.$value;
        }

        return self::link($value);
    }

    public static function linkedInProfile(?string $value): ?string
    {
        $url = self::link($value);
        $parts = $url ? parse_url($url) : [];

        return strtolower($parts['scheme'] ?? '') === 'https'
            && in_array(strtolower($parts['host'] ?? ''), ['linkedin.com', 'www.linkedin.com'], true)
            && ! isset($parts['port'])
            && preg_match('~^/(?:in|pub)/[a-z0-9][a-z0-9/_-]*/?$~iD', $parts['path'] ?? '')
            ? $url : null;
    }

    public static function mediaPath(?string $value): ?string
    {
        if (! $value) {
            return null;
        }
        if (preg_match('#^media/[a-zA-Z0-9._-]+$#D', $value)) {
            return $value;
        }
        $base = rtrim((string) config('filesystems.disks.public.url'), '/').'/';
        if (! str_starts_with($value, $base)) {
            return null;
        }
        $path = substr($value, strlen($base));

        return preg_match('#^media/[a-zA-Z0-9._-]+$#D', $path) ? $path : null;
    }
}
