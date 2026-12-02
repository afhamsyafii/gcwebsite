<?php

namespace App\Http\Controllers\Seo;

use App\Http\Controllers\Controller;
use App\Services\Seo\ContentCatalog;
use App\Services\Seo\SeoManager;
use Illuminate\Support\LazyCollection;

class DiscoveryController extends Controller
{
    public function sitemap(ContentCatalog $catalog, SeoManager $seo, ?int $part = null)
    {
        $settings = $seo->settings(inspectImages: false);
        abort_unless($settings['sitemap_enabled'], 404);
        $size = $settings['sitemap_size'];
        $seen = [];
        $entries = [];
        if ($settings['indexable']) {
            $candidates = LazyCollection::make(fn () => $catalog->all(includeMetadata: false));
            foreach ($candidates->chunk(200) as $batch) {
                $overrides = $seo->overridesFor($batch->pluck('reference')->all());
                foreach ($batch as $content) {
                    $override = $overrides[$content['reference']] ?? [];
                    $meta = $seo->indexing($content, $settings, is_array($override) ? $override : []);
                    $ownUrl = $seo->domain().$content['path'];
                    if (! $meta['sitemap'] || $meta['canonical'] !== $ownUrl || isset($seen[$ownUrl])) {
                        continue;
                    }
                    $seen[$ownUrl] = true;
                    $entries[] = ['canonical' => $meta['canonical'], 'lastmod' => $content['lastmod']];
                }
            }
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

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8', 'X-Robots-Tag' => 'noindex', 'Cache-Control' => 'no-store']);
    }

    public function robots(SeoManager $seo)
    {
        $settings = $seo->settings(inspectImages: false);
        $rules = "User-agent: *\n";
        if (! $settings['indexable']) {
            $rules .= "Disallow: /\n";
        } else {
            foreach (['/admin', '/dashboard', '/login', '/register', '/profile', '/account/', '/staff/', '/forgot-password', '/reset-password', '/notifications', '/page-assets/', '/custom-pages/'] as $path) {
                $rules .= 'Disallow: '.$path."\n";
            }
        }
        if ($settings['sitemap_enabled']) {
            $rules .= 'Sitemap: '.$seo->domain()."/sitemap.xml\n";
        }

        return response($rules, 200, ['Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }
}
