<?php

namespace App\Services\Analytics;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

final class Preference
{
    public const COOKIE = '__Host-gc-analytics';

    private const DECLINED = 'v1.declined';

    public static function browser(Request $request): ?string
    {
        $value = $request->cookie(self::COOKIE);

        return is_string($value) && preg_match('/\Av1\.[a-f0-9]{64}\z/', $value) ? $value : null;
    }

    public static function decided(Request $request): bool
    {
        return self::browser($request) !== null || $request->cookie(self::COOKIE) === self::DECLINED;
    }

    public static function cookie(Request $request, bool $allow): Cookie
    {
        $value = $allow ? (self::browser($request) ?? 'v1.'.bin2hex(random_bytes(32))) : self::DECLINED;

        return Cookie::create(self::COOKIE, $value, now()->addDays(Settings::retentionDays() ?: 90), '/', null, true, true, false, Cookie::SAMESITE_LAX);
    }
}
