<?php

namespace App\Http\Controllers\Frontend;

use App\Services\Analytics\Collector;
use App\Services\Analytics\Preference;
use App\Services\Analytics\PublicPage;
use App\Services\Analytics\Settings;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class AnalyticsController
{
    public function preference(Request $request): Response
    {
        $action = $request->input('choice');
        $accepted = $request->user() === null && in_array($action, ['allow', 'decline'], true)
            && (Settings::enabled() || ($action === 'decline' && Preference::browser($request) !== null));
        $headers = ['Cache-Control' => 'private, no-store'];
        $response = $request->expectsJson()
            ? response()->noContent($accepted ? 204 : 409, $headers)
            : new RedirectResponse($this->returnPath($request->input('return')).'#analytics-preferences', 303, $headers);

        if ($accepted) {
            $response->headers->setCookie(Preference::cookie($request, $action === 'allow'));
        }

        return $response;
    }

    private function returnPath(mixed $return): string
    {
        $path = '/';
        if (is_string($return) && strlen($return) <= 1024) {
            try {
                $value = Crypt::decryptString($return);
                if (str_starts_with($value, 'analytics-return:')) {
                    $path = PublicPage::normalize(substr($value, strlen('analytics-return:'))) ?? '/';
                }
            } catch (DecryptException) {
                // Use the homepage if the return destination cannot be authenticated.
            }
        }

        return $path;
    }

    public function event(Request $request, Collector $collector): Response
    {
        $headers = ['Cache-Control' => 'private, no-store'];
        $scheme = $request->isSecure() || str_starts_with((string) config('app.url'), 'https://') ? 'https' : 'http';
        if (! Settings::enabled() || ! $request->isJson()
            || ! in_array($request->headers->get('Sec-Fetch-Site'), [null, 'same-origin'], true)
            || $request->headers->get('Origin') !== $scheme.'://'.$request->getHttpHost()
            || ! PublicPage::human($request) || ($browser = Preference::browser($request)) === null
            || strlen($request->getContent()) > 2304) {
            return response()->noContent(204, $headers);
        }

        try {
            // The grant is issued only for guest HTML and is bound to the host-only consent cookie.
            // The collector runs without the Laravel session to avoid racing public form state.
            // Fixed buckets bound the number of keys even when the cache retains expired rows.
            $bucket = substr(hash_hmac('sha256', $request->ip() ?? '', app('encrypter')->getKey()), 0, 3);
            $key = 'analytics-event:'.$bucket;
            if (RateLimiter::tooManyAttempts($key, 120)) {
                return response()->noContent(429, $headers);
            }
            RateLimiter::hit($key, 60);
            $collector->accept($request->json('event'), $browser);
        } catch (Throwable) {
            return response()->noContent(503, $headers);
        }

        return response()->noContent(204, $headers);
    }
}
