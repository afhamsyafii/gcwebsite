<?php

namespace App\Services\Seo;

use App\Models\SeoEntry;
use App\Models\SeoSetting;

class SeoManager
{
    public const ORIGIN = 'https://goldcheers.com.my';

    public function settings(bool $inspectImages = true): array
    {
        $values = SeoSetting::find(1)?->values ?? [];
        $settings = array_replace([
            'site_name' => 'Gold-Cheers', 'canonical_domain' => self::ORIGIN,
            'default_title' => 'Gold-Cheers | Digital Solutions for Business',
            'default_description' => 'Gold-Cheers delivers software, digital systems and business solutions to simplify operations and help organisations grow with confidence.',
            'default_image' => self::ORIGIN.'/img/default-logo.png',
            'organization_name' => 'Gold-Cheers Holding (M) Sdn. Bhd.',
            'organization_logo' => self::ORIGIN.'/img/default-logo.png',
            'social_profiles' => [], 'google_verification' => '', 'bing_verification' => '',
            'indexable' => true, 'follow' => true, 'sitemap_enabled' => true, 'sitemap_size' => config('seo.sitemap_size'),
        ], is_array($values) ? $values : []);
        $settings['canonical_domain'] = self::ORIGIN;
        foreach (['site_name', 'default_title', 'default_description', 'organization_name'] as $key) {
            $settings[$key] = MetadataText::plain(is_string($settings[$key]) ? $settings[$key] : '', 500);
        }
        foreach (['indexable', 'follow', 'sitemap_enabled'] as $key) {
            $settings[$key] = $this->flag($settings[$key]);
        }
        $settings['sitemap_size'] = max(1, min(5000, (int) $settings['sitemap_size']));
        foreach (['google_verification', 'bing_verification'] as $key) {
            $settings[$key] = is_string($settings[$key]) && preg_match('/^[A-Za-z0-9_-]{1,255}$/D', $settings[$key]) ? $settings[$key] : '';
        }
        $settings['social_profiles'] = array_values(array_filter(is_array($settings['social_profiles']) ? $settings['social_profiles'] : [], [self::class, 'httpsUrl']));
        if ($inspectImages) {
            foreach (['default_image', 'organization_logo'] as $key) {
                $settings[$key] = app(SocialImage::class)->resolve([$settings[$key]], self::ORIGIN)['url'] ?? null;
            }
        }

        return $settings;
    }

    public static function httpsUrl(mixed $url): bool
    {
        if (! is_string($url) || ! filter_var($url, FILTER_VALIDATE_URL) || preg_match('/[\x00-\x20\\\\]/', $url)) {
            return false;
        }
        $parts = parse_url($url);

        return ($parts['scheme'] ?? '') === 'https' && ! isset($parts['user']) && ! isset($parts['pass']);
    }

    public function flag(mixed $value): bool
    {
        return in_array($value, [true, 1, '1'], true);
    }

    public function overrides(): array
    {
        return SeoEntry::pluck('values', 'reference')->all();
    }

    public function override(string $reference): array
    {
        $values = SeoEntry::where('reference', $reference)->first()?->values;
        $values = is_array($values) ? $values : [];
        foreach (['title', 'description', 'canonical', 'og_title', 'og_description', 'image', 'schema_type', 'service_type'] as $key) {
            if (isset($values[$key]) && ! is_string($values[$key])) {
                unset($values[$key]);
            }
        }

        return $values;
    }

    public function overridesFor(array $references): array
    {
        return SeoEntry::whereIn('reference', $references)->pluck('values', 'reference')->all();
    }

    public function requestOverride(string $reference): array
    {
        $attributes = request()->attributes;
        $key = self::class.':'.$reference;
        if (! $attributes->has($key)) {
            $attributes->set($key, $this->override($reference));
        }

        return $attributes->get($key);
    }

    public function pageHead(): array
    {
        $content = app(ContentCatalog::class)->current();
        $settings = $this->settings();
        $override = $content ? $this->requestOverride($content['reference']) : [];
        $meta = $this->metadata($content, $settings, $override, true, true);
        request()->attributes->set(self::class, $meta['robots']);

        return [$settings, $meta];
    }

    public function responseRobots(): string
    {
        if (request()->attributes->has(self::class)) {
            return request()->attributes->get(self::class);
        }

        $content = app(ContentCatalog::class)->current();

        return $content
            ? $this->indexing($content, $this->settings(inspectImages: false), $this->requestOverride($content['reference']), true)['robots']
            : 'noindex,nofollow';
    }

    public function domain(): string
    {
        return self::ORIGIN;
    }

    public function canonical(?string $url, string $path): string
    {
        $fallback = self::ORIGIN.'/'.ltrim($path, '/');
        if (! $url || ! self::httpsUrl($url) || preg_match('/[%<>"\']/', $url)) {
            return $fallback;
        }
        $parts = parse_url($url);
        $urlPath = $parts['path'] ?? '/';
        if (($parts['host'] ?? '') !== 'goldcheers.com.my' || array_intersect(['port', 'query', 'fragment'], array_keys($parts))
            || str_contains($urlPath, '//') || preg_match('~(?:^|/)\.{1,2}(?:/|$)~', $urlPath)) {
            return $fallback;
        }

        return self::ORIGIN.$urlPath;
    }

    public function resolve(?array $content, bool $requestContext = true, bool $includeSchema = true): array
    {
        return $this->metadata($content, $this->settings(), $content ? $this->override($content['reference']) : [], $requestContext, $includeSchema);
    }

    public function indexing(?array $content, array $settings, array $override, bool $requestContext = false): array
    {
        $canonical = $content ? $this->canonical(is_string($override['canonical'] ?? null) ? $override['canonical'] : null, $content['path']) : null;
        $index = $content && ($content['indexable'] ?? true) && $settings['indexable'] && $this->flag($override['indexable'] ?? true) && (! $requestContext || $this->queryAllowsIndexing());

        return [
            'canonical' => $canonical,
            'indexable' => (bool) $index,
            'robots' => ($index ? 'index' : 'noindex').','.($content && $settings['follow'] && $this->flag($override['follow'] ?? true) ? 'follow' : 'nofollow'),
            'sitemap' => $index && $settings['sitemap_enabled'] && $this->flag($override['sitemap'] ?? true),
        ];
    }

    private function metadata(?array $content, array $settings, array $override, bool $requestContext, bool $includeSchema): array
    {
        $title = MetadataText::first([$override['title'] ?? null, ($content['type'] ?? null) === 'insight' ? ($content['legacy_title'] ?? null) : null, ! empty($content['title']) ? $content['title'].' | '.$settings['site_name'] : null, $settings['default_title'], $settings['site_name']], 200);
        $description = MetadataText::first([$override['description'] ?? null, $content['description'] ?? null, $settings['default_description']], 320);
        $image = app(SocialImage::class)->resolve([$override['image'] ?? null, $content['image'] ?? null, $settings['default_image']], self::ORIGIN);
        $result = $this->indexing($content, $settings, $override, $requestContext) + [
            'title' => $title, 'description' => $description,
            'image' => $image['url'] ?? null, 'image_width' => $image['width'] ?? null, 'image_height' => $image['height'] ?? null,
            'og_title' => MetadataText::first([$override['og_title'] ?? null, $title], 200),
            'og_description' => MetadataText::first([$override['og_description'] ?? null, $description], 320),
            'type' => ($content['type'] ?? null) === 'insight' ? 'article' : 'website', 'lastmod' => $content['lastmod'] ?? null,
        ];
        $result['schema'] = $includeSchema && $content ? app(StructuredData::class)->build($content, $result, $override, $settings, self::ORIGIN) : [];

        return $result;
    }

    private function queryAllowsIndexing(): bool
    {
        foreach (array_keys(request()->query()) as $name) {
            if (! str_starts_with($name, 'utm_') && ! in_array($name, ['gclid', 'dclid', 'fbclid', 'msclkid', 'gbraid', 'wbraid', '_gl'], true)) {
                return false;
            }
        }

        return true;
    }
}
