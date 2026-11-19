<?php

namespace App\Services\Seo;

use App\Models\CustomForm;
use App\Models\Page;
use App\Models\Service;
use App\Services\CustomPageAssets;
use App\Services\Forms\CmsFormBlocks;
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
            '/software-solutions' => ['software', 'Software Solutions', 'Explore software solutions from Gold-Cheers for modern businesses.'],
        ])->map(fn ($v, $path) => ['reference' => 'route:'.$v[0], 'path' => $path, 'title' => $v[1], 'description' => $v[2], 'type' => 'website', 'model' => null, 'image' => null, 'lastmod' => null])->all();
    }

    public function all(): \Generator
    {
        yield from $this->staticPages();
        // Insight details and Careers are currently placeholders, with no working
        // public record renderer. No URLs are invented for them.
        foreach ([Service::query(), Page::with('group')->where('is_active', true)] as $query) {
            foreach ($query->lazyById(200) as $model) {
                if ($this->isRenderable($model)) {
                    yield $this->fromModel($model);
                }
            }
        }
    }

    public function fromModel(Model $model): array
    {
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

    public function isRenderable(Model $model): bool
    {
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
        if (! preg_match('/^(page|service):([1-9][0-9]*)$/D', $reference, $match)) {
            return null;
        }
        $model = $match[1] === 'page' ? Page::with('group')->find($match[2]) : Service::find($match[2]);

        return $model && $this->isRenderable($model) ? $this->fromModel($model) : null;
    }

    public function current(): ?array
    {
        $path = '/'.trim(request()->path(), '/');
        if (isset($this->staticPages()[$path])) {
            return $this->staticPages()[$path];
        }
        $name = request()->route()?->getName();
        if ($name === 'forms.public') {
            $form = CustomForm::where('slug', request()->route('slug'))->where('status', 'published')->first();

            return $form ? ['reference' => 'form:'.$form->id, 'path' => '/forms/'.$form->slug, 'title' => $form->title, 'description' => $form->public_description, 'type' => 'form', 'model' => $form, 'image' => null, 'lastmod' => null, 'indexable' => false] : null;
        }

        if ($name === 'services.show') {
            $model = Service::where('service_slug', request()->route('slug'))->first();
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
}
