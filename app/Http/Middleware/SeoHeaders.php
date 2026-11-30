<?php

namespace App\Http\Middleware;

use App\Services\Seo\ContentCatalog;
use App\Services\Seo\SeoManager;
use Closure;
use Illuminate\Http\Request;

class SeoHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        if ($request->routeIs('custom.pages.preview', 'corporate-profile.preview')) {
            return $response;
        }
        $uri = $request->route()?->uri() ?? '';
        // Assets keep every existing CSP, sandbox, CORS, cache and referrer header.
        if (str_starts_with($uri, 'page-assets/') || str_starts_with($uri, 'custom-pages/') || str_ends_with($uri, '/{assetPath}')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

            return $response;
        }
        if (str_contains($response->headers->get('Content-Type', ''), 'text/html')) {
            $meta = app(SeoManager::class)->resolve(app(ContentCatalog::class)->current(), true, false);
            $response->headers->set('X-Robots-Tag', $request->isMethodSafe() && $response->getStatusCode() === 200 ? $meta['robots'] : 'noindex, nofollow');
            $response->headers->set('Cache-Control', 'private, no-store');
        }

        return $response;
    }
}
