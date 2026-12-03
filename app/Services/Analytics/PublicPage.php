<?php

namespace App\Services\Analytics;

use App\Http\Controllers\Frontend\ContactController;
use Illuminate\Http\Request;

final class PublicPage
{
    public const ATTRIBUTE = 'analytics.public_path';

    public const MARKER = '<!--gc-analytics-event-->';

    private const ROUTES = [
        'home', 'about.index', 'contact.index', 'software.index',
        'services.catalogue', 'services.show', 'frontend.insights.index', 'insights.show',
        'frontend.careers.index', 'frontend.careers.show', 'knowledge.index',
        'knowledge.category', 'knowledge.show', 'faqs.index', 'faqs.show',
        'pages.show', 'custom.page.show', 'custom.page.single',
    ];

    public static function path(Request $request): ?string
    {
        if (! $request->isMethod('GET') || ! in_array($request->route()?->getName(), self::ROUTES, true)
            || $request->user() !== null || ! self::human($request)
            || ! in_array($request->headers->get('Sec-Fetch-Dest'), [null, 'document'], true)
            || ! in_array($request->headers->get('Sec-Fetch-Mode'), [null, 'navigate'], true)) {
            return null;
        }

        if ($request->session()->hasAny([ContactController::CONFIRMATION, 'career_reference', 'custom_form_receipt', 'knowledge_feedback'])
            || ($request->routeIs('services.show') && $request->session()->has('success'))) {
            return null;
        }

        return self::normalize($request->getPathInfo());
    }

    public static function normalize(string $path): ?string
    {
        if (strlen($path) > 255 || ! preg_match('~\A/(?:[a-z0-9][a-z0-9_-]*(?:/[a-z0-9][a-z0-9_-]*)*/?)?\z~i', $path)) {
            return null;
        }

        return rtrim(strtolower($path), '/') ?: '/';
    }

    public static function human(Request $request): bool
    {
        $agent = $request->userAgent();
        if (! $agent || strlen($agent) > 512 || preg_match('/bot|crawler|spider|slurp|headless|lighthouse|facebookexternalhit|curl|wget|python-requests|pingdom|statuscake|monitoring/i', $agent)) {
            return false;
        }

        foreach (['Sec-Purpose', 'Purpose', 'X-Purpose', 'X-Moz'] as $header) {
            if (preg_match('/prefetch|prerender|preview/i', $request->headers->get($header, ''))) {
                return false;
            }
        }

        return true;
    }
}
