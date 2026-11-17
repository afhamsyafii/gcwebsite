<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class VerifyAuthVersion
{
    public function handle(Request $request, Closure $next)
    {
        if ($user = Auth::user()) {
            $fresh = $user->fresh();
            if (! $fresh || ! $fresh->is_active || ! $request->session()->has('auth_version') ||
                ! hash_equals((string) $fresh->auth_version, (string) $request->session()->get('auth_version'))) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return $request->expectsJson() ? response()->json(['message' => 'Please sign in again.'], 401) : redirect()->route('login');
            }
            Auth::setUser($fresh);
        }

        return $next($request);
    }
}
