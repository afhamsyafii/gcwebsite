<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\UserAccounts;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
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

            unset($validated['file_path']);
            $user = app(UserAccounts::class)->create($request->user(), (string) $request->session()->get('auth_version'), $validated, $request->file('file_path'));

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

        } catch (AuthenticationException|AuthorizationException $e) {
            throw $e;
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

            if (empty($validated['password'])) {
                unset($validated['password']);
            }
            unset($validated['file_path']);
            app(UserAccounts::class)->update($request->user(), $user, (string) $request->session()->get('auth_version'), $validated, $request->file('file_path'));

            return response()->json(['success' => true, 'message' => 'User updated successfully.']);
        } catch (AuthenticationException $e) {
            throw $e;
        } catch (AuthorizationException $e) {
            throw $e;
        } catch (ValidationException $e) {
            return response()->json(['errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            report($e);

            return response()->json(['message' => 'Unable to complete the request.'], 500);
        }
    }

    public function destroy(Request $request, User $user)
    {
        Gate::authorize('delete', $user);
        app(UserAccounts::class)->delete($request->user(), $user, (string) $request->session()->get('auth_version'));

        return redirect('/admin/users')->with('success', 'User deleted successfully.');
    }
}
