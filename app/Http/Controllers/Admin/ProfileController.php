<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProfileUpdateRequest;
use App\Security\Rbac;
use App\Services\UserAccounts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view($request->user()->is_admin ? 'admin.profile.edit' : 'profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $saved = app(UserAccounts::class)->profile(
            $request->user(),
            (string) $request->session()->get('auth_version'),
            $request->safe()->only(['name', 'email', 'phone', 'remove_photo']),
            $request->file('profile_image'),
        );

        $request->session()->regenerate();
        $request->session()->put('auth_version', (string) $saved->auth_version);

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Rbac::mutate(function () use ($request, $user) {
            $current = Rbac::actor($user, (string) $request->session()->get('auth_version'));
            if (! Hash::check($request->input('password'), $current->password)) {
                throw ValidationException::withMessages(['password' => 'The password is incorrect.']);
            }
            $current->delete();
        });

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
