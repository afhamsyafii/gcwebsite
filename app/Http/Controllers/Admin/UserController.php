<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class UserController extends Controller
{
    public function index(){
        return view('admin.users.index', [
            'users' => User::all()
        ]);
    }

    public function create(){
        return view('admin.users.create');
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'file_path' => 'nullable|image|max:2048',
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email',
                'password' => 'required|min:6',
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
                    'user' => $user
                ], 200);
            }

            // Fallback for normal form submission
            return redirect()->route('users.index')->with('success', 'User created successfully!');

        } catch (\Illuminate\Validation\ValidationException $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['errors' => $e->errors()], 422);
            }
            throw $e;
        } catch (\Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => $e->getMessage()], 500);
            }
            throw $e;
        }
    }

    public function edit(User $user)
    {
        return response()->json($user);
    }

    public function update(Request $request, User $user)
    {
        try {
            $validated = $request->validate([
                'file_path' => 'nullable|image|max:2048',
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email,' . $user->id,
                'password' => 'nullable|min:6',
            ]);

        // Handle profile image upload separately
        if ($request->hasFile('file_path')) {
            // Delete old image
            if ($user->file_path && Storage::disk('public')->exists($user->file_path)) {
                Storage::disk('public')->delete($user->file_path);
            }

            $validated['file_path'] = $request->file('file_path')->store('profile_images', 'public');
        }

        if (!empty($validated['password'])) {
            $validated['password'] = bcrypt($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        return response()->json(['success' => true, 'message' => 'User updated successfully.']);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }



    public function destroy(User $user){
        if ($user->file_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($user->file_path)) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($user->file_path);
        }
        $user->delete();
        return redirect('/admin/users')->with('success', 'User deleted successfully.');
    }

    
}
