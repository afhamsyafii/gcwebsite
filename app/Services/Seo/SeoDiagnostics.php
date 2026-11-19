<?php

namespace App\Services\Seo;

class SeoDiagnostics
{
    public function issues(array $content, array $meta, array $stored, SeoManager $seo): array
    {
        $issues = [];
        foreach (['title' => 'Missing title', 'description' => 'Missing description', 'image' => 'Missing social image'] as $key => $message) {
            if (! $meta[$key]) {
                $issues[] = $message;
            }
        }
        if (! $meta['indexable']) {
            $issues[] = 'Noindex';
        }
        if (! $meta['sitemap']) {
            $issues[] = 'Sitemap excluded';
        }
        if (! empty($stored['canonical']) && $seo->canonical($stored['canonical'], $content['path']) !== $stored['canonical']) {
            $issues[] = 'Invalid canonical';
        }
        if ($meta['canonical'] !== $seo->domain().$content['path']) {
            $issues[] = 'Alternate canonical: omitted from sitemap';
        }
        if (! empty($stored['image']) && ! app(SocialImage::class)->resolve([$stored['image']], $seo->domain(), $content['image_files'] ?? [])) {
            $issues[] = 'Invalid or missing configured social image';
        }
        if ($meta['image_width'] && ($meta['image_width'] < 1200 || $meta['image_height'] < 630)) {
            $issues[] = 'Social image is smaller than the recommended 1200 × 630 pixels';
        }
        if (MetadataText::first([$stored['description'] ?? null, $content['description'] ?? null], 320) === '') {
            $issues[] = 'Using the default description';
        }
        if (($stored['schema_type'] ?? null) === 'Service') {
            $issues[] = 'Manual Service schema: verify it describes a visible published service';
        }

        return $issues;
    }
}
