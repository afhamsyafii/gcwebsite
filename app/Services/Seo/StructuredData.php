<?php

namespace App\Services\Seo;

class StructuredData
{
    public function types(array $content): array
    {
        $types = ['WebPage'];
        if ($content['type'] === 'service') {
            $types[] = 'Service';
        }
        $extra = match ($content['path']) {
            '/about-us' => 'AboutPage', '/contact-us' => 'ContactPage',
            '/services', '/software-solutions' => 'CollectionPage', default => null,
        };
        if ($extra) {
            $types[] = $extra;
        }

        return $types;
    }

    public function build(array $content, array $meta, array $override, array $settings, string $domain): array
    {
        $organization = ['@type' => 'Organization', '@id' => $domain.'/#organization', 'name' => MetadataText::first([$settings['organization_name'], $settings['site_name']], 200), 'url' => $domain.'/'];
        if ($settings['social_profiles']) {
            $organization['sameAs'] = $settings['social_profiles'];
        }
        if ($settings['organization_logo']) {
            $organization['logo'] = $settings['organization_logo'];
        }
        $types = $this->types($content);
        $type = in_array($override['schema_type'] ?? '', $types, true) ? $override['schema_type'] : end($types);
        $page = ['@type' => $type, '@id' => $meta['canonical'].'#content', 'url' => $meta['canonical'], 'name' => $meta['title'], 'description' => $meta['description']];
        if ($type === 'Service') {
            $page['provider'] = ['@id' => $organization['@id']];
            $page['serviceType'] = MetadataText::first([$override['service_type'] ?? null, $content['title']], 200);
        }
        if ($meta['image']) {
            $page['image'] = $meta['image'];
        }
        $graph = [$organization, ['@type' => 'WebSite', '@id' => $domain.'/#website', 'name' => $settings['site_name'], 'url' => $domain.'/', 'publisher' => ['@id' => $organization['@id']]], $page];
        if ($content['path'] !== '/') {
            $graph[] = ['@type' => 'BreadcrumbList', '@id' => $meta['canonical'].'#breadcrumbs', 'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $domain.'/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => MetadataText::first([$content['title'], $meta['title']], 200), 'item' => $meta['canonical']],
            ]];
        }

        return ['@context' => 'https://schema.org', '@graph' => $graph];
    }
}
