<?php

namespace App\Services\Seo;

use App\Models\Insight;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeCategory;
use App\Models\Page;

class StructuredData
{
    public function build(array $content, array $meta, array $override, array $settings, string $domain): array
    {
        $organization = ['@type' => 'Organization', '@id' => $domain.'/#organization', 'name' => MetadataText::first([$settings['organization_name'] ?? null, $settings['site_name']], 200), 'url' => $domain.'/'];
        if (! empty($settings['social_profiles'])) {
            $organization['sameAs'] = $settings['social_profiles'];
        }
        if (! empty($settings['organization_logo'])) {
            $organization['logo'] = $settings['organization_logo'];
        }
        $graph = [$organization, ['@type' => 'WebSite', '@id' => $domain.'/#website', 'name' => $settings['site_name'], 'url' => $domain.'/', 'publisher' => ['@id' => $organization['@id']]]];
        $defaultType = $content['type'] === 'blog' ? 'BlogPosting' : 'WebPage';
        if ($content['model'] instanceof KnowledgeArticle) {
            $defaultType = $content['model']->is_technical ? 'TechArticle' : 'Article';
        }
        $type = $override['schema_type'] ?? $defaultType;
        if ($type === 'TechArticle' && $content['model'] instanceof KnowledgeArticle && ! $content['model']->is_technical) {
            $type = 'Article';
        }
        $page = ['@type' => $type, '@id' => $meta['canonical'].'#content', 'url' => $meta['canonical'], 'name' => $meta['title'], 'description' => $meta['description']];
        if ($type === 'BlogPosting' && $content['model'] instanceof Insight) {
            $blog = $content['model'];
            $page += ['headline' => $meta['title'], 'datePublished' => $blog->created_at?->toAtomString(), 'dateModified' => $blog->updated_at?->toAtomString(), 'publisher' => ['@id' => $organization['@id']]];
            if ($blog->author) {
                $page['author'] = ['@type' => 'Person', 'name' => MetadataText::plain($blog->author)];
            }
        }
        if ($content['model'] instanceof KnowledgeArticle && in_array($type, ['Article', 'TechArticle'], true)) {
            $article = $content['model'];
            $page += ['headline' => $meta['title'], 'datePublished' => $article->published_at?->toAtomString(), 'dateModified' => $article->updated_at?->toAtomString(), 'publisher' => ['@id' => $organization['@id']]];
            if ($article->author) {
                $page['author'] = ['@type' => 'Person', 'name' => MetadataText::plain($article->author->name)];
            }
        }
        if ($type === 'Service') {
            $page['provider'] = ['@id' => $organization['@id']];
        }
        if ($meta['image']) {
            $page['image'] = $meta['image'];
        }
        foreach (['applicationCategory', 'operatingSystem', 'downloadUrl', 'serviceType'] as $field) {
            if (! empty($override['schema_config'][$field])) {
                $page[$field] = $override['schema_config'][$field];
            }
        }
        $graph[] = $page;
        if ($content['path'] === '/') {
            foreach (app(ContentCatalog::class)->publicServices() as $service) {
                $name = MetadataText::plain($service->title);
                $description = MetadataText::plain($service->short_description);
                if ($name !== '' && $description !== '') {
                    $graph[] = ['@type' => 'Service', '@id' => $domain.'/#service-'.$service->id, 'name' => $name, 'description' => $description, 'serviceType' => $name, 'url' => $meta['canonical'], 'provider' => ['@id' => $organization['@id']]];
                }
            }
        }
        $questions = app(FaqContent::class)->questions($this->faqMarkup($content).app(\App\Services\Knowledge\FaqSections::class)->schemaHtml());
        if ($questions) {
            $graph[] = ['@type' => 'FAQPage', '@id' => $meta['canonical'].'#faq', 'url' => $meta['canonical'], 'mainEntity' => $questions];
        }
        if ($content['path'] !== '/') {
            $graph[] = $this->breadcrumbs($content, $meta, $domain);
        }

        return ['@context' => 'https://schema.org', '@graph' => $graph];
    }

    private function faqMarkup(array $content): string
    {
        $model = $content['model'];
        if ($model instanceof KnowledgeArticle) {
            return app(\App\Services\Knowledge\RichContent::class)->sanitize($model->content);
        }
        if ($model instanceof Page) {
            return in_array($model->page_type, ['html', 'static'], true)
                ? app(CmsDocument::class)->forPage($model)['body'] : ($model->page_content ?? '');
        }
        if (in_array($content['type'], ['blog', 'legal'], true)) {
            return $model->content ?? '';
        }

        return '';
    }

    private function breadcrumbs(array $content, array $meta, string $domain): array
    {
        $items = [['name' => 'Home', 'item' => $domain.'/']];
        $parent = match ($content['type']) {
            'blog' => ['name' => 'News & Updates', 'item' => $domain.'/blogs'],
            'legal' => ['name' => 'Legal Policies', 'item' => $domain.'/legal-policies'],
            'career' => ['name' => 'Careers', 'item' => $domain.'/careers'],
            'faq' => ['name' => 'FAQs', 'item' => $domain.'/faqs'],
            'knowledge_article', 'knowledge_category' => ['name' => 'Knowledge Center', 'item' => $domain.'/knowledge-center'],
            default => null,
        };
        if ($parent) {
            $items[] = $parent;
        } elseif ($content['model'] instanceof Page && $content['model']->group) {
            // Page groups have no public landing route. Preserve their hierarchy without
            // inventing a URL that would return a 404.
            $items[] = ['name' => MetadataText::plain($content['model']->group->group_name)];
        }
        if ($content['model'] instanceof KnowledgeArticle || $content['model'] instanceof KnowledgeCategory) {
            $category = $content['model'] instanceof KnowledgeArticle ? $content['model']->category : $content['model']->parent;
            $chain = [];
            while ($category && count($chain) < 3) {
                $chain[] = ['name' => $category->name, 'item' => $domain.'/knowledge-center/category/'.$category->slug];
                $category = $category->parent;
            }
            array_push($items, ...array_reverse($chain));
        }
        $items[] = ['name' => MetadataText::first([$content['title'], $meta['title']], 200), 'item' => $meta['canonical']];
        foreach ($items as $index => &$item) {
            $item = ['@type' => 'ListItem', 'position' => $index + 1] + $item;
        }

        return ['@type' => 'BreadcrumbList', '@id' => $meta['canonical'].'#breadcrumbs', 'itemListElement' => $items];
    }
}
