<?php

namespace App\Services\Analytics;

use Illuminate\Http\Request;

final class Attribution
{
    private const SEARCH = ['google.com', 'google.com.my', 'google.co.uk', 'bing.com', 'yahoo.com', 'duckduckgo.com', 'baidu.com', 'ecosia.org'];

    private const SOCIAL = ['facebook.com', 'instagram.com', 'linkedin.com', 'tiktok.com', 'youtube.com', 'reddit.com', 'x.com', 'twitter.com', 't.co', 'threads.net'];

    public static function from(Request $request): array
    {
        $host = self::host($request->headers->get('Referer'));
        $site = self::host(config('app.url'));
        $source = 'direct';
        $domain = null;

        if ($host !== null && ($site === null || ! self::belongsTo($host, preg_replace('/\Awww\./', '', $site)))) {
            $domain = self::matchDomain($host, self::SEARCH);
            $source = $domain === null ? 'referral' : 'organic';
            if ($domain === null) {
                $domain = self::matchDomain($host, self::SOCIAL);
                $source = $domain === null ? 'referral' : 'social';
            }
            $domain ??= self::matchDomain($host, self::configuredList('analytics.referring_domains', self::validDomain(...)));
        }

        $campaign = $request->query('utm_campaign');
        if (is_string($campaign) && self::validCampaign($campaign)
            && in_array($campaign, self::configuredList('analytics.campaigns', self::validCampaign(...)), true)) {
            $source = 'campaign';
        }

        $agent = strtolower($request->userAgent() ?? '');
        $device = match (true) {
            (bool) preg_match('/ipad|tablet|kindle|silk|android(?!.*mobile)/', $agent) => 'tablet',
            (bool) preg_match('/mobile|iphone|ipod|android/', $agent) => 'mobile',
            (bool) preg_match('/windows nt|macintosh|x11|cros/', $agent) => 'desktop',
            default => 'unknown',
        };
        $browser = match (true) {
            (bool) preg_match('~(?:edg|edga|edgios)/~', $agent) => 'edge',
            (bool) preg_match('~(?:opr|opios|samsungbrowser)/~', $agent) => 'other',
            (bool) preg_match('~(?:firefox|fxios)/~', $agent) => 'firefox',
            (bool) preg_match('~(?:chrome|crios|chromium)/~', $agent) => 'chrome',
            str_contains($agent, 'safari/') => 'safari',
            default => 'unknown',
        };

        return ['traffic_source' => $source, 'referring_domain' => $domain, 'device' => $device, 'browser_family' => $browser];
    }

    private static function host(?string $url): ?string
    {
        if ($url === null || strlen($url) > 2048 || preg_match('/[\x00-\x20\x7f\\\\]/', $url)) {
            return null;
        }

        $parts = parse_url($url);
        $host = strtolower(rtrim($parts['host'] ?? '', '.'));

        return in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            && ! isset($parts['user']) && ! isset($parts['pass']) && self::validDomain($host) ? $host : null;
    }

    private static function validDomain(string $value): bool
    {
        return strlen($value) <= 128 && (bool) preg_match('/\A(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]{1,62}\z/', $value);
    }

    private static function validCampaign(string $value): bool
    {
        return strlen($value) <= 40 && (bool) preg_match('/\A[a-z0-9][a-z0-9_-]*\z/', $value);
    }

    private static function configuredList(string $key, callable $valid): array
    {
        $list = config($key);

        return is_string($list) && strlen($list) <= 4096 ? array_filter(explode(',', $list), $valid) : [];
    }

    private static function matchDomain(string $host, array $domains): ?string
    {
        foreach ($domains as $domain) {
            if (self::belongsTo($host, $domain)) {
                return $domain;
            }
        }

        return null;
    }

    private static function belongsTo(string $host, string $domain): bool
    {
        return $host === $domain || str_ends_with($host, '.'.$domain);
    }
}
