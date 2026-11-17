<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Security\Rbac;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class PasswordController extends Controller
{
    /**
     * Update the user's password.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        $user = Rbac::mutate(function () use ($request, $validated) {
            $user = Rbac::actor($request->user(), (string) $request->session()->get('auth_version'));
            if (! Hash::check($validated['current_password'], $user->password)) {
                throw ValidationException::withMessages(['current_password' => 'The password is incorrect.']);
            }
            $user->update(['password' => Hash::make($validated['password'])]);
            Rbac::audit('user.password_changed', 'user:'.$user->id, [], $user->id);

            return $user;
        });
        $request->session()->regenerate();
        $request->session()->put('auth_version', (string) $user->auth_version);

        return back()->with('status', 'password-updated');
    }
}
