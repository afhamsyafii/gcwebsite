<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\StaffInvitation;
use App\Services\Forms\CaptchaScope;
use App\Services\Forms\Recaptcha;
use App\Services\StaffInvitations;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class StaffInvitationController extends Controller
{
    public function create(StaffInvitation $invitation)
    {
        return response()->view('auth.staff-invitation', ['invitation' => $invitation])->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function store(Request $request, StaffInvitation $invitation, StaffInvitations $service)
    {
        $data = $request->validate(['invitation_token' => 'required|string|size:64', 'email' => 'required|email|max:255', 'password' => ['required', 'confirmed', Password::min(12)], 'roles' => 'prohibited', 'role_ids' => 'prohibited', 'is_admin' => 'prohibited', 'is_active' => 'prohibited', 'auth_version' => 'prohibited', 'permissions' => 'prohibited']);
        $captcha = app(Recaptcha::class);
        $stamp = $captcha->verifyFor(CaptchaScope::StaffInvitation, $request->input('g-recaptcha-response'), authRequest: $request);
        $service->accept($invitation, $data['invitation_token'], $data['email'], $data['password'], $stamp);
        if ($request->expectsJson()) {
            return response()->json(['redirect' => route('login')]);
        }

        return redirect()->route('login')->with('status', 'Your staff account is active. Sign in with your new password.');
    }
}
