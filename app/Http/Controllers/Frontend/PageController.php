<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Services\CustomPageAssets;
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

    private function renderPage(Page $page)
    {
        if (in_array($page->page_type, ['html', 'static'], true)) {
            app(CustomPageAssets::class)->file($page, 'index.html');
            $url = app(CustomPageAssets::class)->privatePath($page->file_path)
                ? route('custom.page.asset', ['pageId' => $page->id, 'version' => basename($page->file_path), 'assetPath' => 'index.html'])
                : url('/page-assets/'.$page->id.'/index.html');

            return view('frontend.custom-pages.static', ['page' => $page, 'documentUrl' => $url]);
        }

        return view('frontend.custom-pages.show', compact('page'));
    }

    public function asset(string $groupSlug, string $pageSlug, string $assetPath)
    {
        $page = Page::where('is_active', true)->where('slug', $pageSlug)->whereHas('group', fn ($q) => $q->where('slug', $groupSlug))->firstOrFail();

        return $this->serveAsset($page, $assetPath);
    }

    public function standaloneAsset(string $pageId, string $assetPath)
    {
        return $this->serveAsset(Page::whereKey($pageId)->where('is_active', true)->firstOrFail(), $assetPath);
    }

    public function versionAsset(string $pageId, string $version, string $assetPath)
    {
        $page = Page::whereKey($pageId)->where('is_active', true)->firstOrFail();
        abort_unless(app(CustomPageAssets::class)->privatePath($page->file_path) && hash_equals(basename($page->file_path), $version), 404);

        return $this->serveAsset($page, $assetPath);
    }

    public function legacyAsset(string $pageId, ?string $assetPath = null)
    {
        $page = Page::whereKey($pageId)->where('is_active', true)->firstOrFail();
        if (! $assetPath || strtolower($assetPath) === 'index.html') {
            return redirect($page->full_url, 301);
        }

        return $this->serveAsset($page, $assetPath);
    }

    private function serveAsset(Page $page, string $assetPath)
    {
        abort_unless(in_array($page->page_type, ['html', 'static'], true), 404);
        $assets = app(CustomPageAssets::class);
        $file = $assets->file($page, $assetPath);
        $extension = strtolower(pathinfo($assetPath, PATHINFO_EXTENSION));
        if (in_array($extension, ['html', 'htm', 'svg'], true)) {
            abort_if(filesize($file) > config('custom-pages.max_html_bytes'), 404);
            try {
                $assets->validateDocument(file_get_contents($file), $extension);
            } catch (\Throwable) {
                abort(404);
            }
        }

        return response()->file($file, [
            'Content-Type' => CustomPageAssets::TYPES[$extension],
            'Content-Security-Policy' => CustomPageAssets::CSP,
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
            'Cache-Control' => 'private, no-store',
            'Access-Control-Allow-Origin' => '*',
            'Cross-Origin-Resource-Policy' => 'cross-origin',
        ]);
    }
}
