<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class PrivateSubmissionResponses
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if ($request->routeIs('contact.store', 'frontend.careers.apply', 'frontend.careers.submit', 'forms.submit', 'services.quote',
            'knowledge.feedback', 'faqs.feedback', 'login.attempt', 'password.email', 'password.reset', 'password.store', 'staff.invitation.accept')) {
            $response->headers->set('Cache-Control', 'private, no-store');
            if (! $response->headers->has('X-Robots-Tag')) {
                $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
            }
        }

        if ($request->routeIs('password.reset', 'password.store')) {
            $response->headers->set('Referrer-Policy', 'no-referrer');
        }

        return $response;
    }
}
