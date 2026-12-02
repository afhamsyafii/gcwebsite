<?php

namespace App\Services\Seo;

use App\Http\Controllers\Frontend\ContactController;
use App\Models\Career;
use App\Models\CustomForm;
use App\Models\Faq;
use App\Models\Insight;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeCategory;
use App\Models\Page;
use App\Models\Service;
use App\Services\CustomPageAssets;
use App\Services\Forms\CmsFormBlocks;
use App\Services\Insights\Presentation;
use App\Services\Knowledge\FaqSections;
use App\Services\Knowledge\Search;
use Illuminate\Database\Eloquent\Model;

class ContentCatalog
{
    public function staticPages(): array
    {
        return collect([
            '/' => ['home', null, null],
            '/about-us' => ['about', 'About Us', 'Learn about Gold-Cheers and our approach to digital transformation and business technology.'],
            '/contact-us' => ['contact', 'Contact Us', 'Contact Gold-Cheers to discuss software, digital transformation and business solutions.'],
            '/services' => ['services', 'Business Services', 'Explore Gold-Cheers business services and digital solutions.'],
            '/knowledge-center' => ['knowledge', 'Knowledge Center', 'Practical Gold-Cheers knowledge, business technology articles and guidance.'],
            '/careers' => ['careers', 'Careers at Gold-Cheers', 'Explore open opportunities to contribute to business technology and digital transformation at Gold-Cheers.'],
            '/insights' => ['insights', 'Insights & Company News', 'Discover Gold-Cheers company updates and practical perspectives on business technology and digital transformation.'],
            '/faqs' => ['faqs', 'Frequently Asked Questions', 'Answers to common questions about Gold-Cheers business services.'],
            '/software-solutions' => ['software', 'Software Solutions', 'Explore software solutions from Gold-Cheers for modern businesses.'],
        ])->map(fn ($v, $path) => ['reference' => 'route:'.$v[0], 'path' => $path, 'title' => $v[1], 'description' => $v[2], 'type' => 'website', 'model' => null, 'image' => null, 'lastmod' => null])->all();
    }

    public function all(bool $includeMetadata = true): \Generator
    {
        yield from $this->staticPages();
        // Only implemented, publicly eligible record renderers enter discovery.
        foreach ([Career::open(), Insight::published(), KnowledgeArticle::published(), Faq::published(), KnowledgeCategory::visible(), Service::query(), Page::with('group')->where('is_active', true)] as $query) {
            foreach ($query->lazyById(200) as $model) {
                if ($this->isRenderable($model, fromPublicScope: true)) {
                    yield $this->fromModel($model, $includeMetadata);
                }
            }
        }
    }

    public function fromModel(Model $model, bool $includeMetadata = true): array
    {
        if ($model instanceof Career) {
            return ['reference' => 'career:'.$model->id, 'path' => '/careers/'.$model->slug, 'title' => $model->career_title, 'description' => $includeMetadata ? MetadataText::plain($model->career_description, 320) : null, 'type' => 'career', 'model' => $model, 'image' => null, 'lastmod' => $model->updated_at?->toAtomString()];
        }
        if ($model instanceof Insight) {
            $presentation = $includeMetadata ? app(Presentation::class) : null;

            return ['reference' => 'insight:'.$model->id, 'path' => '/insights/'.$model->slug, 'title' => $model->title, 'legacy_title' => $model->meta_title, 'description' => $presentation ? MetadataText::first([$model->meta_description, $presentation->excerpt($model, 320)], 320) : null, 'type' => 'insight', 'model' => $model, 'image' => $presentation?->image($model)['url'] ?? null, 'lastmod' => $model->updated_at?->toAtomString()];
        }
        if ($model instanceof KnowledgeArticle || $model instanceof Faq || $model instanceof KnowledgeCategory) {
            $kind = $model instanceof KnowledgeArticle ? 'knowledge_article' : ($model instanceof Faq ? 'faq' : 'knowledge_category');
            $path = match ($kind) {
                'knowledge_article' => '/knowledge-center/'.$model->slug, 'faq' => '/faqs/'.$model->slug, default => '/knowledge-center/category/'.$model->slug
            };
            $asset = $includeMetadata
                ? ($model instanceof KnowledgeArticle ? $model->featuredImage : ($model instanceof KnowledgeCategory ? $model->image : null))
                : null;

            return ['reference' => $kind.':'.$model->id, 'path' => $path, 'title' => $model->title ?? $model->question ?? $model->name, 'description' => $model->excerpt ?? $model->answer ?? $model->description, 'type' => $kind, 'model' => $model, 'image' => $asset && $asset->isPublic() ? '/knowledge-center/media/'.$asset->id : null, 'lastmod' => $model->updated_at?->toAtomString()];
        }
        $service = $model instanceof Service;

        return [
            'reference' => ($service ? 'service:' : 'page:').$model->id,
            'path' => $service ? '/services/'.$model->service_slug : $model->full_url,
            'title' => $service ? $model->service_title : $model->page_name,
            'description' => $service ? $model->service_desc : $model->page_content,
            'indexable' => $service || ! preg_match(CmsFormBlocks::MARKER, $model->page_content ?? ''),
            'type' => $service ? 'service' : 'page', 'model' => $model, 'image' => null,
            'lastmod' => $model->updated_at?->toAtomString(),
        ];
    }

    public function isRenderable(Model $model, bool $fromPublicScope = false): bool
    {
        if ($model instanceof Career) {
            return $this->validSlug($model->slug) && ($fromPublicScope || Career::open()->whereKey($model->id)->exists());
        }
        if ($model instanceof Insight) {
            return $this->validSlug($model->slug) && ($fromPublicScope || Insight::published()->whereKey($model->id)->exists());
        }
        if ($model instanceof KnowledgeArticle || $model instanceof Faq || $model instanceof KnowledgeCategory) {
            if ($fromPublicScope) {
                return $this->validSlug($model->slug);
            }
            if (! $this->validSlug($model->slug)) {
                return false;
            }
            $query = match (true) {
                $model instanceof KnowledgeCategory => KnowledgeCategory::visible(),
                $model instanceof Faq => Faq::published(),
                default => KnowledgeArticle::published(),
            };

            return $query->whereKey($model->id)->exists();
        }
        $slug = $model instanceof Service ? $model->service_slug : $model->slug;
        if (! $this->validSlug($slug)) {
            return false;
        }
        if ($model instanceof Service) {
            return MetadataText::plain($model->service_title) !== '' && trim($model->service_content ?? '') !== '';
        }
        if (! $model instanceof Page || ! $model->is_active || $model->trashed()
            || ($model->page_group_id && (! $model->group || ! $this->validSlug($model->group->slug)))) {
            return false;
        }
        if ($model->page_type === 'wysiwyg') {
            return trim($model->page_content ?? '') !== '';
        }
        if (! in_array($model->page_type, ['html', 'static'], true)) {
            return false;
        }
        try {
            $assets = app(CustomPageAssets::class);
            $file = $assets->file($model, 'index.html');
            if (filesize($file) > config('custom-pages.max_html_bytes')) {
                return false;
            }
            $assets->validateDocument(file_get_contents($file), 'html');

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    private function validSlug(?string $slug): bool
    {
        // Existing CMS slugs are retained by main; do not impose the stricter
        // new-slug creation rule on already-published URLs (for example underscores).
        return is_string($slug) && $slug !== '' && strlen($slug) <= 255
            && ! in_array($slug, ['.', '..'], true)
            && ! preg_match('~[%\x00-\x20\x7f/\\\\?#<>"\']~', $slug);
    }

    public function find(string $reference): ?array
    {
        foreach ($this->staticPages() as $content) {
            if ($content['reference'] === $reference) {
                return $content;
            }
        }
        if (! preg_match('/^(page|service|insight|career|knowledge_article|faq|knowledge_category):([1-9][0-9]*)$/D', $reference, $match)) {
            return null;
        }
        $model = match ($match[1]) {
            'career' => Career::find($match[2]), 'insight' => Insight::find($match[2]), 'page' => Page::with('group')->find($match[2]), 'service' => Service::find($match[2]), 'knowledge_article' => KnowledgeArticle::find($match[2]), 'faq' => Faq::find($match[2]), default => KnowledgeCategory::find($match[2])
        };

        return $model && $this->isRenderable($model) ? $this->fromModel($model) : null;
    }

    public function current(): ?array
    {
        $path = '/'.trim(request()->path(), '/');
        if ($page = $this->staticPages()[$path] ?? null) {
            if ($path === '/careers' && request()->hasSession() && request()->session()->has('career_reference')) {
                $page['indexable'] = false;
            }
            if ($path === '/contact-us' && (request()->routeIs('contact.store') || (request()->hasSession()
                && (request()->session()->get(ContactController::CONFIRMATION) === true || request()->session()->has('errors'))))) {
                $page['indexable'] = false;
            }

            return $page;
        }
        $name = request()->route()?->getName();
        if ($name === 'frontend.careers.apply' || $name === 'frontend.careers.submit') {
            return ['reference' => 'career:application-form', 'path' => '/careers/'.request()->route('slug').'/apply', 'title' => 'Apply for an opportunity at Gold-Cheers', 'description' => 'Submit your application privately.', 'type' => 'career-form', 'model' => null, 'image' => null, 'lastmod' => null, 'indexable' => false];
        }
        if ($name === 'frontend.careers.show') {
            $model = request()->attributes->get(Career::class)
                ?? Career::open()->where('slug', request()->route('slug'))->first();

            return $model && $this->isRenderable($model, fromPublicScope: true) ? $this->fromModel($model) : null;
        }
        if ($name === 'insights.show') {
            $model = request()->attributes->get(Insight::class)
                ?? Insight::published()->where('slug', request()->route('slug'))->first();

            return $model && $this->isRenderable($model, fromPublicScope: true) ? $this->fromModel($model) : null;
        }
        if ($name === 'knowledge.search') {
            return ['reference' => 'knowledge:search', 'path' => '/knowledge-center/search', 'title' => 'Search the Knowledge Center', 'description' => 'Search articles and FAQs.', 'type' => 'search', 'model' => null, 'image' => null, 'lastmod' => null, 'indexable' => false];
        }
        if (in_array($name, ['knowledge.show', 'knowledge.category', 'faqs.show'], true)) {
            $model = match ($name) {
                'knowledge.show' => KnowledgeArticle::published(), 'faqs.show' => Faq::published(), default => KnowledgeCategory::visible()
            };
            $model = $model->where('slug', request()->route('slug'))->first();

            return $model && $this->isRenderable($model, fromPublicScope: true) ? $this->fromModel($model) : null;
        }
        if ($name === 'forms.public') {
            $form = CustomForm::where('slug', request()->route('slug'))->where('status', 'published')->first();

            return $form ? ['reference' => 'form:'.$form->id, 'path' => '/forms/'.$form->slug, 'title' => $form->title, 'description' => $form->public_description, 'type' => 'form', 'model' => $form, 'image' => null, 'lastmod' => null, 'indexable' => false] : null;
        }

        if (in_array($name, ['services.show', 'services.quote'], true)) {
            $model = request()->attributes->get(Service::class)
                ?? Service::where('service_slug', request()->route('slug'))->first();
        } elseif (in_array($name, ['pages.show', 'custom.page.show', 'custom.page.single'], true)) {
            $model = Page::with('group')->where('is_active', true)->where('slug', request()->route('pageSlug') ?? request()->route('slug'))->first();
            if ($name === 'custom.page.show' && $model?->group?->slug !== request()->route('groupSlug')) {
                return null;
            }
        } else {
            return null;
        }

        return $model && $this->isRenderable($model) ? $this->fromModel($model) : null;
    }

    public function visibleFaqs(array $content)
    {
        $model = $content['model'];
        $items = collect();
        if ($model instanceof Faq) {
            return collect([$model]);
        }
        if ($model instanceof KnowledgeArticle) {
            $items = $model->faqs()->published()->orderBy('sort_order')->get();
            $items = $items->merge(app(FaqSections::class)->fromMarkup($model->content));
        } elseif ($model instanceof KnowledgeCategory) {
            $items = Faq::published()->where('category_id', $model->id)->orderBy('sort_order')->limit(10)->get();
        } elseif ($model instanceof Page && $model->page_type === 'wysiwyg') {
            $items = app(FaqSections::class)->fromMarkup($model->page_content ?? '');
        } elseif ($content['path'] === '/knowledge-center') {
            $items = Faq::published()->where('is_featured', true)->orderBy('sort_order')->limit(6)->get();
        } elseif ($content['path'] === '/faqs') {
            $q = Faq::published();
            // The controller validates these values before the page layout resolves metadata.
            if (is_string(request('q')) && request('q') !== '') {
                app(Search::class)->filter($q, ['question', 'answer', 'keywords'], request('q'));
            }
            if (request('category')) {
                $q->where('category_id', request('category'));
            }
            if (request('service')) {
                $q->where('service_id', request('service'))->whereHas('service');
            }
            $items = $q->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('id')->paginate(15)->getCollection();
        }

        return $items->unique('id');
    }
}
