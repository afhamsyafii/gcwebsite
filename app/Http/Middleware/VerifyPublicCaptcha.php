<?php

namespace App\Http\Middleware;

use App\Services\Forms\Recaptcha;
use Closure;
use Illuminate\Http\Request;

class VerifyPublicCaptcha
{
    public function handle(Request $request, Closure $next, string $context = 'public')
    {
        $captcha = app(Recaptcha::class);
        if ($captcha->required($context, false)) {
            $token = $request->input('g-recaptcha-response');
            $captcha->verify(is_string($token) ? $token : null);
        }

        return $next($request);
    }
}
