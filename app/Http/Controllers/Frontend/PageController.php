<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Services\CustomPageAssets;
use App\Services\CustomPagePreview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PageController extends Controller
{
    public function show(string $groupSlug, string $pageSlug)
    {
        $page = Page::with('group')->where('is_active', true)->where('slug', $pageSlug)->whereHas('group', fn ($q) => $q->where('slug', $groupSlug))->first();

        return $page ? $this->renderPage($page) : $this->historical('/pages/'.$groupSlug.'/'.$pageSlug);
    }

    public function showSingle(string $pageSlug)
    {
        $page = Page::where('slug', $pageSlug)->where('is_active', true)->first();
        if (! $page) {
            return $this->historical('/pages/'.$pageSlug);
        }

        return $page->page_group_id ? redirect($page->full_url, 301) : $this->renderPage($page);
    }

    public function legacy(string $slug)
    {
        $page = Page::where('slug', $slug)->where('is_active', true)->first();

        // Keep main's /page/{slug} response usable for existing menus and clients.
        return $page ? $this->renderPage($page) : $this->historical('/page/'.$slug);
    }

    private function historical(string $path)
    {
        $id = DB::table('custom_page_urls')->where('path', $path)->value('page_id');
        $page = $id ? Page::whereKey($id)->where('is_active', true)->first() : null;
        abort_unless($page, 404);

        return redirect($page->full_url, 301);
    }

    public function preview(Request $request, Page $page)
    {
        return response($this->renderPage($page, $request))
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Frame-Options', 'DENY')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    private function renderPage(Page $page, ?Request $previewRequest = null)
    {
        $preview = $previewRequest !== null;
        if (in_array($page->page_type, ['html', 'static'], true)) {
            $assets = app(CustomPageAssets::class);
            $assets->file($page, 'index.html');
            $documentUrl = match (true) {
                $preview => app(CustomPagePreview::class)->documentUrl($page, $previewRequest->user(), $previewRequest->session()->getId()),
                $assets->privatePath($page->file_path) => route('custom.page.asset', [
                    'pageId' => $page->id,
                    'version' => basename($page->file_path),
                    'assetPath' => 'index.html',
                ]),
                default => url('/page-assets/'.$page->id.'/index.html'),
            };

            return view('frontend.custom-pages.static', compact('page', 'documentUrl', 'preview'));
        }

        return view('frontend.custom-pages.show', compact('page', 'preview'));
    }

    public function previewAsset(int $pageId, string $scope, string $grant, string $assetPath, CustomPagePreview $preview)
    {
        return $this->serveAsset($preview->resolve($pageId, $scope, $grant), $assetPath, "/page-preview-assets/{$pageId}/{$scope}");
    }

    public function asset(string $groupSlug, string $pageSlug, string $assetPath)
    {
        $page = Page::where('is_active', true)->where('slug', $pageSlug)->whereHas('group', fn ($q) => $q->where('slug', $groupSlug))->firstOrFail();

        return $this->serveAsset($page, $assetPath, '/pages/'.rawurlencode($groupSlug).'/'.rawurlencode($pageSlug));
    }

    public function standaloneAsset(string $pageId, string $assetPath)
    {
        return $this->serveAsset(Page::whereKey($pageId)->where('is_active', true)->firstOrFail(), $assetPath, "/page-assets/{$pageId}");
    }

    public function versionAsset(string $pageId, string $version, string $assetPath)
    {
        $page = Page::whereKey($pageId)->where('is_active', true)->firstOrFail();
        abort_unless(app(CustomPageAssets::class)->privatePath($page->file_path) && hash_equals(basename($page->file_path), $version), 404);

        return $this->serveAsset($page, $assetPath, "/page-assets/{$pageId}/v/{$version}");
    }

    public function legacyAsset(string $pageId, ?string $assetPath = null)
    {
        $page = Page::whereKey($pageId)->where('is_active', true)->firstOrFail();
        if (! $assetPath || strtolower($assetPath) === 'index.html') {
            return redirect($page->full_url, 301);
        }

        return $this->serveAsset($page, $assetPath, "/custom-pages/{$pageId}");
    }

    private function serveAsset(Page $page, string $assetPath, string $assetBase)
    {
        abort_unless(in_array($page->page_type, ['html', 'static'], true), 404);
        $assets = app(CustomPageAssets::class);
        $file = $assets->file($page, $assetPath);
        $extension = strtolower(pathinfo($assetPath, PATHINFO_EXTENSION));
        $html = in_array($extension, ['html', 'htm'], true);
        if ($html || $extension === 'svg') {
            abort_if(filesize($file) > config('custom-pages.max_html_bytes'), 404);
            try {
                $document = file_get_contents($file);
                $assets->validateDocument($document, $extension);
            } catch (\Throwable) {
                abort(404);
            }
        }

        $headers = [
            'Content-Type' => CustomPageAssets::TYPES[$extension],
            'Content-Security-Policy' => $assets->contentPolicy(url($assetBase).'/'),
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
            'Cache-Control' => 'private, no-store',
            'Access-Control-Allow-Origin' => '*',
            'Cross-Origin-Resource-Policy' => 'cross-origin',
            'X-Robots-Tag' => 'noindex, nofollow',
        ];

        if ($html) {
            // Keep the uploaded bytes and parser mode, including a UTF-8 BOM and doctype.
            preg_match('/\A(?:\xEF\xBB\xBF)?(?:\s*<!--.*?-->)*\s*(?:<!doctype\s+html\s*>\s*)?/is', $document, $opening);
            $offset = strlen($opening[0]);
            $bridge = file_get_contents(resource_path('js/custom-page-document.js'));
            $document = substr_replace($document, '<script>'.$bridge.'</script>', $offset, 0);

            return response($document, 200, $headers);
        }

        return response()->file($file, $headers);
    }
}
