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
        if (config('seo.redirect_canonical') && app()->environment('production') && in_array($request->getHost(), ['bestie.com.my', 'www.bestie.com.my'], true) && ($request->getHost() !== 'bestie.com.my' || ! $request->isSecure()) && $request->isMethodSafe()) {
            return redirect(config('seo.domain').$request->getRequestUri(), 301);
        }
        $response = $next($request);
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        if (! in_array($request->method(), ['GET', 'HEAD'], true) || $response->getStatusCode() !== 200) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        } elseif (str_contains($response->headers->get('Content-Type', ''), 'text/html')) {
            $meta = app(SeoManager::class)->resolve(app(ContentCatalog::class)->current(), true, false);
            $response->headers->set('X-Robots-Tag', $meta['robots']);
            // Consent/session-specific configuration must never leak through a shared page cache.
            $response->headers->set('Cache-Control', 'private, no-store');
        } elseif (! $request->routeIs('custom.page.asset', 'custom.page.single-asset', 'custom.page.legacy', 'knowledge.media')) {
            $response->headers->set('X-Robots-Tag', $response->headers->get('X-Robots-Tag', 'noindex, nofollow'));
        }

        return $response;
    }
}
