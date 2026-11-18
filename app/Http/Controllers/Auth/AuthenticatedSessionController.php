<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $fresh = $request->user()->fresh();
        if (! $fresh || ! $fresh->is_active || ! hash_equals((string) $fresh->auth_version, (string) $request->session()->get('auth_version'))) {
            Auth::logout();
            $request->session()->invalidate();

            return back()->withErrors(['email' => 'Unable to complete sign in. Please try again.']);
        }
        $request->session()->regenerate();

        return redirect()->intended(route($request->user()->can('dashboard.view') ? 'dashboard' : 'profile.edit', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
