<?php

namespace App\Support;

use Illuminate\Support\Str;

final class ContactLinks
{
    private const SOCIAL_HOSTS = [
        'facebook' => ['facebook.com', 'www.facebook.com', 'm.facebook.com', 'web.facebook.com', 'fb.com', 'fb.watch'],
        'instagram' => ['instagram.com', 'www.instagram.com'],
        'youtube' => ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be'],
        'tiktok' => ['tiktok.com', 'www.tiktok.com', 'm.tiktok.com', 'vm.tiktok.com', 'vt.tiktok.com'],
    ];

    public static function email(?string $value): ?string
    {
        return $value && ! preg_match('/[\x00-\x20\x7f]/', $value) && filter_var($value, FILTER_VALIDATE_EMAIL) ? 'mailto:'.rawurlencode($value) : null;
    }

    public static function phone(?string $value): ?string
    {
        if (! $value || ! preg_match('/^\+?[0-9 ()-]{5,30}$/D', $value)) {
            return null;
        }
        $number = preg_replace('/[ ()-]/', '', $value);

        return preg_match('/^\+?[0-9]{5,30}$/D', $number) ? 'tel:'.$number : null;
    }

    public static function social(string $channel, ?string $value): ?string
    {
        $url = SafeUrls::link($value);
        $parts = $url ? parse_url($url) : [];
        $path = trim(rawurldecode($parts['path'] ?? ''), '/');

        return strtolower($parts['scheme'] ?? '') === 'https'
            && in_array(strtolower($parts['host'] ?? ''), self::SOCIAL_HOSTS[$channel] ?? [], true)
            && ! isset($parts['port']) && $path !== ''
            && ! preg_match('~^(?:l\.php|redirect|share(?:r\.php)?|login(?:\.php)?|accounts/login)(?:/|$)~i', $path)
            ? $url : null;
    }

    public static function directions(?string $address): ?string
    {
        $address = Str::squish($address ?? '');

        return $address === '' ? null : 'https://www.google.com/maps/dir/?'.http_build_query(['api' => 1, 'destination' => $address], encoding_type: PHP_QUERY_RFC3986);
    }
}
