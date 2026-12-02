<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\PasswordRecovery;
use App\Services\Forms\CaptchaScope;
use App\Services\Forms\Recaptcha;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class PasswordResetLinkController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request, PasswordRecovery $recovery): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:254'],
        ]);

        $captcha = app(Recaptcha::class);
        $stamp = $captcha->verifyFor(CaptchaScope::ForgotPassword, $request->input('g-recaptcha-response'), authRequest: $request);

        try {
            if ($recovery->admit($data['email'], $captcha, $stamp)) {
                return back()->with('status', __('If this address is eligible, a password reset link may arrive. If no email arrives, wait a few minutes before trying again.'));
            }
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable) {
            Log::warning('Password recovery queue admission failed.');
        }

        return back()->withErrors(['email' => __('Password recovery is temporarily unavailable. Please try again shortly.')]);
    }
}
