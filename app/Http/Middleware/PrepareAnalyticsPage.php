<?php

namespace App\Http\Middleware;

use App\Services\Analytics\Collector;
use App\Services\Analytics\Preference;
use App\Services\Analytics\PublicPage;
use App\Services\Analytics\Settings;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class PrepareAnalyticsPage
{
    public function handle(Request $request, Closure $next): Response
    {
        $path = null;
        try {
            if (Settings::enabled() || Preference::browser($request) !== null) {
                $path = PublicPage::path($request);
                if ($path !== null) {
                    $request->attributes->set(PublicPage::ATTRIBUTE, Crypt::encryptString('analytics-return:'.$path));
                }
            }
        } catch (Throwable) {
            // Analytics must never prevent a public response.
        }

        $response = $next($request);
        if ($path === null || $response->getStatusCode() !== 200
            || ! str_starts_with(strtolower($response->headers->get('Content-Type', '')), 'text/html')) {
            return $response;
        }

        $content = $response->getContent();
        if (! is_string($content) || ($position = strpos($content, PublicPage::MARKER)) === false) {
            return $response;
        }

        $meta = '';
        try {
            if (Settings::enabled() && ($browser = Preference::browser($request)) !== null) {
                $token = app(Collector::class)->issue($request, $browser, $path);
                $meta = '<meta name="gc-analytics-event" content="'.e($token).'">';
                $response->headers->set('Cache-Control', 'private, no-store');
                $response->headers->remove('Content-Length');
                $response->headers->remove('ETag');
            }
        } catch (Throwable) {
            // Decline measurement if an event cannot be issued.
        }

        return $response->setContent(substr_replace($content, $meta, $position, strlen(PublicPage::MARKER)));
    }
}
