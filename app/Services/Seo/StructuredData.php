<?php

namespace App\Services\Seo;

use App\Models\Career;
use App\Models\Faq;
use App\Models\Insight;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeCategory;

class StructuredData
{
    public function types(array $content): array
    {
        $types = ['WebPage'];
        if ($content['type'] === 'service') {
            $types[] = 'Service';
        }
        if ($content['type'] === 'knowledge_article') {
            $types[] = ($content['model']->is_technical ? 'TechArticle' : 'Article');
        }
        if ($content['type'] === 'insight') {
            $types = [...$types, 'Article', 'BlogPosting'];
        }
        $extra = match ($content['path']) {
            '/about-us' => 'AboutPage', '/contact-us' => 'ContactPage',
            '/services', '/software-solutions', '/knowledge-center', '/faqs', '/insights', '/careers' => 'CollectionPage', default => null,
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
        if ($content['type'] === 'knowledge_article') {
            $record = $content['model'];
            $page['headline'] = MetadataText::plain($record->title, 200);
            $page['datePublished'] = $record->published_at?->toAtomString();
            $page['dateModified'] = $record->updated_at?->toAtomString();
            $page['publisher'] = ['@id' => $organization['@id']];
            if ($record->author) {
                $page['author'] = ['@type' => 'Person', 'name' => MetadataText::plain($record->author->name, 200)];
            }
        }
        if ($content['type'] === 'insight') {
            $record = $content['model'];
            $page['headline'] = MetadataText::plain($record->title, 200);
            $page['datePublished'] = $record->publicDate()?->toAtomString();
            $page['dateModified'] = $record->updated_at?->toAtomString();
            $page['publisher'] = ['@id' => $organization['@id']];
            if ($record->author) {
                $page['author'] = ['@type' => 'Person', 'name' => MetadataText::plain($record->author, 200)];
            }
        }
        if ($meta['image']) {
            $page['image'] = $meta['image'];
        }
        $graph = [$organization, ['@type' => 'WebSite', '@id' => $domain.'/#website', 'name' => $settings['site_name'], 'url' => $domain.'/', 'publisher' => ['@id' => $organization['@id']]], $page];
        if ($content['path'] !== '/') {
            $crumbs = [['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $domain.'/']];
            $model = $content['model'];
            if ($model instanceof Career) {
                $crumbs[] = ['@type' => 'ListItem', 'position' => 2, 'name' => 'Careers', 'item' => $domain.'/careers'];
            }
            if ($model instanceof Insight) {
                $crumbs[] = ['@type' => 'ListItem', 'position' => 2, 'name' => 'Insights', 'item' => $domain.'/insights'];
            }
            if ($model instanceof KnowledgeArticle || $model instanceof KnowledgeCategory || $model instanceof Faq) {
                $root = $model instanceof Faq ? '/faqs' : '/knowledge-center';
                $crumbs[] = ['@type' => 'ListItem', 'position' => count($crumbs) + 1, 'name' => $root === '/faqs' ? 'FAQs' : 'Knowledge Center', 'item' => $domain.$root];
                $category = $model instanceof KnowledgeCategory ? $model->parent : $model->category;
                $ancestors = [];
                while ($category && count($ancestors) < 3) {
                    array_unshift($ancestors, $category);
                    $category = $category->parent;
                }
                foreach ($ancestors as $ancestor) {
                    $crumbs[] = ['@type' => 'ListItem', 'position' => count($crumbs) + 1, 'name' => MetadataText::plain($ancestor->name), 'item' => $domain.'/knowledge-center/category/'.$ancestor->slug];
                }
            }
            $crumbs[] = ['@type' => 'ListItem', 'position' => count($crumbs) + 1, 'name' => MetadataText::first([$content['title'], $meta['title']], 200), 'item' => $meta['canonical']];
            $graph[] = ['@type' => 'BreadcrumbList', '@id' => $meta['canonical'].'#breadcrumbs', 'itemListElement' => $crumbs];
        }

        $faqs = app(ContentCatalog::class)->visibleFaqs($content);
        if ($faqs->isNotEmpty()) {
            $graph[] = ['@type' => 'FAQPage', '@id' => $meta['canonical'].'#faqs', 'mainEntity' => $faqs->map(fn ($faq) => ['@type' => 'Question', 'name' => MetadataText::plain($faq->question), 'acceptedAnswer' => ['@type' => 'Answer', 'text' => MetadataText::plain($faq->answer)]])->values()->all()];
        }

        return ['@context' => 'https://schema.org', '@graph' => $graph];
    }
}
