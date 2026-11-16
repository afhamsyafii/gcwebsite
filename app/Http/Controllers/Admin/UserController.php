<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index()
    {
        return view('admin.users.index', [
            'users' => User::all(),
        ]);
    }

    public function create()
    {
        return view('admin.users.create');
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'file_path' => 'nullable|image|mimes:jpg,jpeg,png,gif,webp|extensions:jpg,jpeg,png,gif,webp|max:2048',
                'is_admin' => 'prohibited',
                'auth_version' => 'prohibited',
                'roles' => 'prohibited', 'permissions' => 'prohibited', 'is_active' => 'prohibited', 'rbac_managed' => 'prohibited',
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email',
                'password' => ['required', Password::defaults()],
            ]);

            if ($request->hasFile('file_path')) {
                $validated['file_path'] = $request->file('file_path')->store('profile_images', 'public');
            }

            $validated['password'] = bcrypt($validated['password']);

            $user = User::create($validated);

            // ✅ Always return JSON if AJAX request
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'User created successfully',
                    'user' => $user,
                ], 200);
            }

            // Fallback for normal form submission
            return redirect()->route('users.index')->with('success', 'User created successfully!');

        } catch (ValidationException $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['errors' => $e->errors()], 422);
            }
            throw $e;
        } catch (\Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                report($e);

                return response()->json(['message' => 'Unable to complete the request.'], 500);
            }
            throw $e;
        }
    }

    public function edit(User $user)
    {
        Gate::authorize('update', $user);

        return response()->json($user);
    }

    public function update(Request $request, User $user)
    {
        Gate::authorize('update', $user);
        try {
            $validated = $request->validate([
                'file_path' => 'nullable|image|mimes:jpg,jpeg,png,gif,webp|extensions:jpg,jpeg,png,gif,webp|max:2048',
                'is_admin' => 'prohibited',
                'auth_version' => 'prohibited',
                'roles' => 'prohibited', 'permissions' => 'prohibited', 'is_active' => 'prohibited', 'rbac_managed' => 'prohibited',
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email,'.$user->id,
                'password' => ['nullable', Password::defaults()],
            ]);

            // Handle profile image upload separately
            if ($request->hasFile('file_path')) {
                // Delete old image
                if ($user->file_path && Storage::disk('public')->exists($user->file_path)) {
                    Storage::disk('public')->delete($user->file_path);
                }

                $validated['file_path'] = $request->file('file_path')->store('profile_images', 'public');
            }

            if (! empty($validated['password'])) {
                $validated['password'] = bcrypt($validated['password']);
            } else {
                unset($validated['password']);
            }

            $user->update($validated);

            return response()->json(['success' => true, 'message' => 'User updated successfully.']);
        } catch (ValidationException $e) {
            return response()->json(['errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            report($e);

            return response()->json(['message' => 'Unable to complete the request.'], 500);
        }
    }

    public function destroy(User $user)
    {
        Gate::authorize('delete', $user);
        $path = $user->file_path;
        $user->delete();
        if ($path) {
            Storage::disk('public')->delete($path);
        }

        return redirect('/admin/users')->with('success', 'User deleted successfully.');
    }
}
