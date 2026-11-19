<?php

namespace App\Http\Controllers\Seo;

use App\Http\Controllers\Controller;
use App\Services\Seo\ContentCatalog;
use App\Services\Seo\SeoManager;

class DiscoveryController extends Controller
{
    public function sitemap(ContentCatalog $catalog, SeoManager $seo, ?int $part = null)
    {
        $seo->overrides(); // One bulk metadata query for sitemap enumeration.
        $size = config('seo.sitemap_size');
        $seen = [];
        $entries = [];
        foreach ($catalog->all() as $content) {
            $meta = $seo->resolve($content, false, false);
            $ownUrl = $seo->domain().$content['path'];
            if (! $meta['sitemap'] || $meta['canonical'] !== $ownUrl || isset($seen[$ownUrl])) {
                continue;
            }
            $seen[$ownUrl] = true;
            $entries[] = ['canonical' => $meta['canonical'], 'lastmod' => $meta['lastmod']];
        }
        $chunks = array_chunk($entries, $size);
        if ($part !== null) {
            abort_unless($part > 0 && isset($chunks[$part - 1]), 404);
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?>';
        $escape = fn ($s) => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        if ($part === null && count($chunks) > 1) {
            $xml .= '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
            foreach ($chunks as $i => $chunk) {
                $xml .= '<sitemap><loc>'.$escape($seo->domain().'/sitemap-'.($i + 1).'.xml').'</loc></sitemap>';
            }
            $xml .= '</sitemapindex>';
        } else {
            $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
            foreach ($part === null ? $entries : $chunks[$part - 1] as $entry) {
                $xml .= '<url><loc>'.$escape($entry['canonical']).'</loc>';
                if ($entry['lastmod']) {
                    $xml .= '<lastmod>'.$escape($entry['lastmod']).'</lastmod>';
                }
                $xml .= '</url>';
            }
            $xml .= '</urlset>';
        }

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8', 'X-Robots-Tag' => 'noindex']);
    }

    public function robots(SeoManager $seo)
    {
        $rules = "User-agent: *\n";
        $rules .= ($seo->settings()['indexable'] ?? true)
            ? "Disallow: /admin/\nDisallow: /login\nDisallow: /register\nDisallow: /forgot-password\nDisallow: /reset-password/\nDisallow: /visitor-analytics/\nDisallow: /link-storage\n"
            : "Disallow: /\n";

        return response($rules.'Sitemap: '.$seo->domain()."/sitemap.xml\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function indexNowKey(string $key, SeoManager $seo)
    {
        $settings = $seo->settings();
        abort_unless(($settings['indexnow_enabled'] ?? false) && ! empty($settings['indexnow_key']) && hash_equals($settings['indexnow_key'], $key), 404);

        return response($key, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
