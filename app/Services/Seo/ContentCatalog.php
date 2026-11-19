<?php

namespace App\Services\Seo;

use App\Models\Insight;
use App\Models\Career;
use App\Models\CustomForm;
use App\Models\Faq;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeCategory;
use App\Models\Page;
use App\Models\Service;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;

class ContentCatalog
{
    private array $resolved = [];

    private ?Collection $services = null;

    private array $unavailable = [];

    public function unavailable(): array
    {
        return $this->unavailable;
    }

    public function publicServices(): Collection
    {
        return $this->services ??= Service::where('status', 'active')->orderBy('sort_order')->get();
    }

    public function useModel(Model $model): void
    {
        $this->resolved[request()->path()] = $this->isRenderable($model) ? $this->fromModel($model) : null;
    }

    public function fromModel(Model $model): array
    {
        if ($model instanceof KnowledgeArticle || $model instanceof KnowledgeCategory || $model instanceof Faq) {
            return $this->knowledgeContent($model);
        }
        $type = match (true) {
            $model instanceof CustomForm => 'form',
            $model instanceof Insight => 'insight',
            $model instanceof Career => 'career',
            default => 'page',
        };
        $path = match ($type) {
            'form' => '/forms/'.$model->slug,
            'insight' => '/insights/'.$model->slug,
            'career' => '/careers/'.$model->slug,
            'legal' => '/legal-policies/'.$model->slug,
            default => '/pages/'.($model->group ? $model->group->slug.'/' : '').$model->slug,
        };

        return [
            'reference' => $type.':'.$model->getKey(), 'path' => $path,
            'title' => $model->seo_title ?: ($model->title ?: ($model->page_name ?: $model->position_name)),
            'description' => $model->seo_description ?: ($model->short_description ?: ($model instanceof CustomForm ? $model->public_description : ($model->description ?: $model->page_content))),
            'image' => $model instanceof Insight && $model->image ? '/storage/'.$model->image : null,
            'type' => $type, 'model' => $model, 'lastmod' => $model->updated_at?->toAtomString(),
        ];
    }

    public function staticPages(): array
    {
        return collect([
            '/' => ['home', 'Bestie Malaysia | E-Hailing, Rides & Delivery App', 'Discover Bestie Malaysia for e-hailing rides, parcel delivery and pet transport. Explore our services and download the Bestie app.'],
            '/insights' => ['insights.index', 'Insights | Bestie Malaysia', 'Read the latest insights and updates from Bestie Malaysia.'],
            '/careers' => ['career.index', 'Careers | Bestie Malaysia', 'Explore open positions and career opportunities at Bestie Malaysia.'],
            '/contact' => ['contact.index', 'Contact | Bestie Malaysia', 'Contact Bestie Malaysia with your questions and enquiries.'],
            '/knowledge-center' => ['knowledge.index', 'Knowledge Center | Bestie Malaysia', 'Find Bestie guides, tutorials and frequently asked questions.'],
            '/faqs' => ['faqs.index', 'Frequently Asked Questions | Bestie Malaysia', 'Find answers to published Bestie questions and explore related guides.'],
            '/legal-policies' => ['legals.index', 'Legal Policies | Bestie Malaysia', 'Read Bestie Malaysia’s published legal policies.'],
        ])->map(fn ($v, $path) => ['reference' => 'route:'.$v[0], 'path' => $path, 'title' => $v[1], 'description' => $v[2], 'type' => 'website', 'model' => null, 'image' => null, 'lastmod' => null])->all();
    }

    public function current(): ?array
    {
        $path = request()->path();
        if (! array_key_exists($path, $this->resolved)) {
            $this->resolved[$path] = $this->resolveCurrent();
        }

        return $this->resolved[$path];
    }

    private function resolveCurrent(): ?array
    {
        $path = '/'.trim(request()->path(), '/');
        $staticPages = $this->staticPages();
        if (isset($staticPages[$path])) {
            return $staticPages[$path];
        }
        if (request()->routeIs('knowledge.search')) {
            return ['reference' => 'route:knowledge.search', 'path' => '/knowledge-center/search', 'title' => 'Search Knowledge Center | Bestie Malaysia', 'description' => 'Search published Bestie guides, FAQs and categories.', 'type' => 'search', 'indexable' => false, 'model' => null, 'image' => null];
        }
        $name = request()->route()?->getName();
        $slug = request()->route('slug');
        $model = match ($name) {
            'knowledge.show' => KnowledgeArticle::published()->with(['category.parent.parent', 'featuredImage', 'author'])->where('slug', $slug)->first(),
            'knowledge.category' => KnowledgeCategory::visible()->with(['parent.parent', 'image'])->where('slug', $slug)->first(),
            'faqs.show' => Faq::published()->with('category.parent.parent')->where('slug', $slug)->first(),
            'forms.public' => CustomForm::where('status', 'published')->where('slug', request()->route('slug'))->first(),
            'insights.show' => Insight::where('status', 'published')->where('slug', $slug)->first(),
            'career.show' => Career::published()->where('slug', $slug)->first(),
            'custom.page.show' => Page::with('group')->where('is_active', true)->where('slug', request()->route('pageSlug'))->whereHas('group', fn ($q) => $q->where('slug', request()->route('groupSlug')))->first(),
            'custom.page.single' => Page::where('is_active', true)->whereNull('page_group_id')->where('slug', request()->route('pageSlug'))->first(),
            default => null,
        };

        return $model && $this->isRenderable($model) ? $this->fromModel($model) : null;
    }

    public function all(): \Generator
    {
        yield from $this->staticPages();
        foreach (CustomForm::where('status', 'published')->lazyById(500) as $form) {
            if ($this->isRenderable($form)) {
                yield $this->fromModel($form);
            }
        }
        foreach ([KnowledgeArticle::published()->with(['category.parent.parent', 'featuredImage']), KnowledgeCategory::visible()->with(['parent.parent', 'image']), Faq::published()->with('category.parent.parent'), Insight::where('status', 'published'), Career::published(), Page::with('group')->where('is_active', true)] as $query) {
            foreach ($query->lazyById(500) as $model) {
                if ($this->isRenderable($model)) {
                    yield $this->fromModel($model);
                } else {
                    $content = $this->fromModel($model);
                    $this->unavailable[$content['reference']] = $content;
                }
            }
        }
    }

    public function isRenderable(Model $model): bool
    {
        if (! $this->validSlug($model->slug)) {
            return false;
        }
        if ($model instanceof KnowledgeArticle || $model instanceof Faq) {
            return $model->status === 'published' && $model->is_public && $model->published_at && $model->published_at->lte(now()) && $model->category && $this->visibleCategory($model->category);
        }
        if ($model instanceof KnowledgeCategory) {
            return $this->visibleCategory($model);
        }
        if ($model instanceof CustomForm) {
            return $model->available();
        }
        if ($model instanceof Career) {
            return $model->status === Career::STATUS_OPEN;
        }
        if ($model instanceof Insight) {
            return $model->status === 'published';
        }
        if ($model instanceof Page) {
            if (! $model->is_active || $model->trashed()
                || ($model->page_group_id && (! $model->group || ! $this->validSlug($model->group->slug)))) {
                return false;
            }

            return ! in_array($model->page_type, ['html', 'static'], true)
                || File::isFile(public_path("custom-pages/{$model->id}/index.html"));
        }

        return true;
    }

    private function visibleCategory(KnowledgeCategory $category): bool
    {
        $seen = [];
        while ($category) {
            if (! $category->is_visible || isset($seen[$category->id]) || count($seen) >= 3) {
                return false;
            }
            $seen[$category->id] = true;
            if (! $category->parent_id) {
                return true;
            }
            $category = $category->parent;
            if (! $category) {
                return false;
            }
        }

        return false;
    }

    private function knowledgeContent(Model $model): array
    {
        [$type, $path, $title, $description, $image] = match (true) {
            $model instanceof KnowledgeArticle => ['knowledge_article', '/knowledge-center/'.$model->slug, $model->title, $model->excerpt, $model->featuredImage],
            $model instanceof Faq => ['faq', '/faqs/'.$model->slug, $model->question, MetadataText::plain($model->answer, 320), null],
            default => ['knowledge_category', '/knowledge-center/category/'.$model->slug, $model->name, $model->description, $model->image],
        };
        return [
            'reference' => $type.':'.$model->id, 'path' => $path, 'title' => $title, 'description' => $description,
            'image' => $image ? route('knowledge.media', $image, absolute: false) : null,
            'image_files' => app(\App\Services\Knowledge\Media::class)->imageFiles($image),
            'type' => $type, 'model' => $model, 'lastmod' => $model->updated_at?->toAtomString(),
        ];
    }

    public function aboutUrl(): string
    {
        $pages = Page::with('group')->where('is_active', true)
            ->whereIn('slug', ['about-us', 'about', 'about-bestie'])->orderBy('id')->get();
        $page = $pages->first(fn (Page $page) => $this->isRenderable($page));

        if (! $page) {
            return route('contact.index');
        }

        return $page->group
            ? route('custom.page.show', ['groupSlug' => $page->group->slug, 'pageSlug' => $page->slug])
            : route('custom.page.single', ['pageSlug' => $page->slug]);
    }

    private function validSlug(?string $slug): bool
    {
        return is_string($slug) && $slug !== '' && ! str_contains($slug, '%') && ! in_array($slug, ['.', '..'], true)
            && ! preg_match('/[\\x00-\\x20\\x7f\/\\\\\\\\?#]/', rawurldecode($slug));
    }

    public function find(string $reference): ?array
    {
        foreach ($this->staticPages() as $content) {
            if ($content['reference'] === $reference) {
                return $content;
            }
        }
        if (! preg_match('/^(form|blog|career|legal|page|knowledge_article|knowledge_category|faq):([1-9][0-9]*)$/D', $reference, $match)) {
            return null;
        }
        $model = match ($match[1]) {
            'knowledge_article' => KnowledgeArticle::with(['category.parent.parent', 'featuredImage', 'author'])->find($match[2]),
            'knowledge_category' => KnowledgeCategory::with(['parent.parent', 'image'])->find($match[2]),
            'faq' => Faq::with('category.parent.parent')->find($match[2]),
            'form' => CustomForm::find($match[2]),
            'insight' => Insight::find($match[2]),
            'career' => Career::find($match[2]),
            'page' => Page::with('group')->find($match[2]),
        };

        return $model && $this->isRenderable($model) ? $this->fromModel($model) : null;
    }
}
