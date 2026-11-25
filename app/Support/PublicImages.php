<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

final class PublicImages
{
    public static function path(?string $value): ?string
    {
        if (! is_string($value) || $value === '' || preg_match('~[\x00-\x1f\x7f\\\\:?#]|(^|/)\.{1,2}(/|$)|^/|//~', $value) || ! preg_match('~\.(png|jpe?g|gif|webp|avif|ico)$~iD', $value)) {
            return null;
        }
        try {
            if (config('filesystems.disks.public.driver') !== 'local') {
                return null;
            }
            $d = Storage::disk('public');
            $root = realpath($d->path(''));
            if (! $root) {
                return null;
            }
            $walk = $d->path('');
            foreach (explode('/', $value) as $part) {
                $walk = rtrim($walk, '/').'/'.$part;
                if (is_link($walk)) {
                    return null;
                }
            }
            $real = realpath($walk);

            return $real && is_file($real) && str_starts_with($real, $root.DIRECTORY_SEPARATOR) ? $value : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public static function url(?string $value, string $fallback = 'img/default-logo.png'): string
    {
        return self::availableUrl($value) ?? asset($fallback);
    }

    public static function availableUrl(?string $value): ?string
    {
        $path = self::path($value);

        return $path ? asset('storage/'.implode('/', array_map('rawurlencode', explode('/', $path)))) : null;
    }
}
