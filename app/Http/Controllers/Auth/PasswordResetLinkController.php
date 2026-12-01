<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Forms\CaptchaScope;
use App\Services\Forms\Recaptcha;
use Illuminate\Auth\Events\PasswordResetLinkSent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use SensitiveParameter;
use Throwable;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $captcha = app(Recaptcha::class);
        $stamp = $captcha->verifyFor(CaptchaScope::ForgotPassword, $request->input('g-recaptcha-response'), authRequest: $request);
        $deliver = null;
        DB::transaction(function () use ($request, $captcha, $stamp, &$deliver) {
            $captcha->assertCurrent(CaptchaScope::ForgotPassword, $stamp);

            // Let the broker enforce throttling and issue the token while CAPTCHA settings are current.
            Password::sendResetLink($request->only('email'), function (User $user, #[SensitiveParameter] string $token) use (&$deliver): void {
                $deliver = fn () => $this->deliver($user, $token);
            });
        });

        $deliver?->__invoke();

        return back()->with('status', __('If this address is eligible, a password reset link may arrive. If no email arrives, wait a few minutes before trying again.'));
    }

    private function deliver(User $user, #[SensitiveParameter] string $token): void
    {
        try {
            $user->sendPasswordResetNotification($token);
        } catch (Throwable) {
            // The transport may have accepted the message before failing. Keep the broker's token and throttle intact.
            Log::warning('Password recovery mail delivery could not be confirmed.');

            return;
        }

        event(new PasswordResetLinkSent($user));
    }
}
