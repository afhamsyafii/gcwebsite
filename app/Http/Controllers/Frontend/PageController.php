<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Services\Seo\CmsDocument;
use App\Services\Seo\ContentCatalog;
use Illuminate\Support\Facades\File;

class PageController extends Controller
{
    public function show(string $groupSlug, string $pageSlug)
    {
        $page = Page::with('group')->where('is_active', true)->where('slug', $pageSlug)
            ->whereHas('group', fn ($query) => $query->where('slug', $groupSlug))->firstOrFail();

        return $this->renderPage($page);
    }

    public function showSingle(string $pageSlug)
    {
        $page = Page::whereNull('page_group_id')->where('slug', $pageSlug)
            ->where('is_active', true)->firstOrFail();

        return $this->renderPage($page);
    }

    private function renderPage(Page $page)
    {
        abort_unless(app(ContentCatalog::class)->isRenderable($page), 404);
        app(ContentCatalog::class)->useModel($page);
        $data = ['page' => $page, 'group' => $page->group];

        if (! in_array($page->page_type, ['html', 'static'], true)) {
            return view('frontend.custom-pages.show', $data);
        }

        $document = app(CmsDocument::class)->forPage($page);

        return view('frontend.custom-pages.static', $data + ['document' => $document]);
    }

    public function asset(string $groupSlug, string $pageSlug, string $assetPath)
    {
        $page = Page::with('group')->where('is_active', true)->where('slug', $pageSlug)
            ->whereHas('group', fn ($query) => $query->where('slug', $groupSlug))->firstOrFail();

        return $this->serveAsset($page, $assetPath);
    }

    public function standaloneAsset(string $pageId, string $assetPath)
    {
        $page = Page::whereKey($pageId)->whereNull('page_group_id')->where('is_active', true)->firstOrFail();

        return $this->serveAsset($page, $assetPath);
    }

    public function legacyAsset(string $pageId, ?string $assetPath = null)
    {
        $page = Page::with('group')->whereKey($pageId)->where('is_active', true)->firstOrFail();
        abort_unless(app(ContentCatalog::class)->isRenderable($page), 404);

        if ($assetPath === null || $assetPath === '' || strtolower($assetPath) === 'index.html') {
            $url = $page->group
                ? route('custom.page.show', ['groupSlug' => $page->group->slug, 'pageSlug' => $page->slug])
                : route('custom.page.single', ['pageSlug' => $page->slug]);

            return redirect($url, 301);
        }

        return $this->serveAsset($page, $assetPath);
    }

    private function serveAsset(Page $page, string $assetPath)
    {
        abort_unless(app(ContentCatalog::class)->isRenderable($page)
            && in_array($page->page_type, ['html', 'static'], true), 404);
        abort_if(str_contains($assetPath, '..') || str_contains($assetPath, '\\') || str_starts_with($assetPath, '/'), 404);

        $extension = strtolower(pathinfo($assetPath, PATHINFO_EXTENSION));
        // Fixed MIME types plus nosniff prevent HTML disguised as an image or text file.
        $contentTypes = [
            'css' => 'text/css', 'js' => 'text/javascript', 'json' => 'application/json',
            'map' => 'application/json', 'txt' => 'text/plain',
            'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
            'gif' => 'image/gif', 'webp' => 'image/webp', 'svg' => 'image/svg+xml', 'ico' => 'image/x-icon',
            'woff' => 'font/woff', 'woff2' => 'font/woff2', 'ttf' => 'font/ttf', 'otf' => 'font/otf',
            'mp4' => 'video/mp4', 'webm' => 'video/webm',
        ];
        abort_unless(isset($contentTypes[$extension]), 404);

        $directory = realpath(public_path("custom-pages/{$page->id}"));
        $filePath = realpath(public_path("custom-pages/{$page->id}/{$assetPath}"));
        abort_unless($directory && $filePath && str_starts_with($filePath, $directory.DIRECTORY_SEPARATOR) && File::isFile($filePath), 404);

        return response()->file($filePath, [
            'Content-Type' => $contentTypes[$extension],
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
