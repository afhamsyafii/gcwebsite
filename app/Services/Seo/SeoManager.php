<?php

namespace App\Services\Seo;

use App\Models\SeoEntry;
use App\Models\SeoSetting;

class SeoManager
{
    private ?array $settings = null;

    private ?array $entries = null;

    private array $entryCache = [];

    public function settings(): array
    {
        return $this->settings ??= array_replace([
            'site_name' => 'Bestie Malaysia', 'canonical_domain' => config('seo.domain'),
            'default_title' => 'Bestie Malaysia', 'default_description' => 'Discover Bestie Malaysia and explore our services.',
            'indexable' => true, 'follow' => true,
        ], SeoSetting::find(1)?->values ?? []);
    }

    public function overrides(): array
    {
        return $this->entries ??= SeoEntry::pluck('values', 'reference')->all();
    }

    public function override(string $reference): array
    {
        if ($this->entries !== null) {
            return $this->entries[$reference] ?? [];
        }

        return $this->entryCache[$reference] ??= (SeoEntry::where('reference', $reference)->first()?->values ?? []);
    }

    public function domain(): string
    {
        // The official origin is deliberately fixed; host headers never influence SEO URLs.
        return rtrim(config('seo.domain'), '/');
    }

    public function canonical(?string $url, string $path): string
    {
        $fallback = $this->domain().'/'.ltrim($path, '/');
        if (! $url) {
            return $fallback;
        }
        $parts = parse_url($url);
        if ($parts === false || ($parts['scheme'] ?? '') !== 'https' || ($parts['host'] ?? '') !== 'bestie.com.my' || isset($parts['user']) || isset($parts['pass']) || isset($parts['port']) || isset($parts['query']) || isset($parts['fragment']) || str_contains($url, '\\')) {
            return $fallback;
        }

        return $this->domain().($parts['path'] ?? '/');
    }

    public function resolve(?array $content, bool $requestContext = true, bool $includeSchema = true): array
    {
        $settings = $this->settings();
        $override = $content ? $this->override($content['reference']) : [];
        $title = MetadataText::first([$override['title'] ?? null, $content['title'] ?? null, $settings['default_title'], $settings['site_name']], 200);
        $description = MetadataText::first([$override['description'] ?? null, $content['description'] ?? null, $settings['default_description']], 320);
        $canonical = $this->canonical($override['canonical'] ?? null, $content['path'] ?? '/'.trim(request()->path(), '/'));
        $queryAllowsIndexing = ! $requestContext || $this->queryAllowsIndexing($content);
        $index = $content && ($content['indexable'] ?? true) && ($settings['indexable'] ?? true) && ($override['indexable'] ?? true) && $queryAllowsIndexing;
        if ($requestContext && $queryAllowsIndexing && $content
            && in_array($content['path'], ['/blogs', '/careers'], true)
            && $canonical === $this->domain().$content['path'] && (int) request()->query('page', 1) > 1) {
            $canonical .= '?page='.(int) request()->query('page');
        }
        $image = app(SocialImage::class)->resolve([$override['image'] ?? null, $content['image'] ?? null, $settings['default_image'] ?? null], $this->domain(), $content['image_files'] ?? []);
        $result = [
            'title' => $title, 'description' => $description,
            'canonical' => $canonical, 'indexable' => (bool) $index,
            'robots' => ($index ? 'index' : 'noindex').','.($content && ($settings['follow'] ?? true) && ($override['follow'] ?? true) ? 'follow' : 'nofollow'),
            'sitemap' => $index && ($override['sitemap'] ?? true),
            'image' => $image['url'] ?? null, 'image_width' => $image['width'] ?? null, 'image_height' => $image['height'] ?? null,
            'og_title' => MetadataText::first([$override['og_title'] ?? null, $title], 200),
            'og_description' => MetadataText::first([$override['og_description'] ?? null, $description], 320),
            'type' => in_array($content['type'] ?? '', ['blog', 'knowledge_article'], true) ? 'article' : 'website',
            'lastmod' => $content['lastmod'] ?? null,
        ];
        $result['schema'] = $includeSchema && $content
            ? app(StructuredData::class)->build($content, $result, $override, $settings, $this->domain()) : [];

        return $result;
    }

    private function queryAllowsIndexing(?array $content): bool
    {
        foreach (request()->query() as $name => $value) {
            // Campaign identifiers do not change the document and never enter its canonical.
            if (str_starts_with($name, 'utm_') || in_array($name, ['gclid', 'dclid', 'fbclid', 'msclkid', 'gbraid', 'wbraid', '_gl'], true)) {
                continue;
            }
            if ($name === 'page' && in_array($content['path'] ?? '', ['/blogs', '/careers'], true)
                && is_scalar($value) && preg_match('/^[1-9][0-9]{0,8}$/D', (string) $value)) {
                continue;
            }

            // Search, category, location and unknown parameters are non-indexable variants.
            return false;
        }

        return true;
    }
}
