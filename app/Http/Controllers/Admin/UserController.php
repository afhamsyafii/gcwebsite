<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\StaffInvitation;
use App\Models\User;
use App\Security\Rbac;
use App\Services\StaffLifecycle;
use App\Services\UserAccounts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['q' => 'nullable|string|max:100', 'status' => 'nullable|in:active,inactive,suspended', 'role' => 'nullable|integer', 'sort' => 'nullable|in:name,email,created_at,last_login_at', 'direction' => 'nullable|in:asc,desc', 'per_page' => 'nullable|in:20,50,100', 'verified' => 'nullable|in:yes,no']);
        $query = User::with('roles');
        if ($request->filled('q')) {
            $query->where(fn ($q) => $q->where('name', 'like', '%'.$filters['q'].'%')->orWhere('email', 'like', '%'.$filters['q'].'%'));
        }
        if ($request->filled('role')) {
            $query->whereHas('roles', fn ($q) => $q->where('roles.id', $filters['role']));
        }
        if ($request->filled('status')) {
            $query->where('is_active', $filters['status'] === 'active');
            if ($filters['status'] !== 'active') {
                $filters['status'] === 'suspended' ? $query->whereNotNull('suspended_at') : $query->whereNull('suspended_at');
            }
        }
        if ($request->filled('verified')) {
            $filters['verified'] === 'yes' ? $query->whereNotNull('email_verified_at') : $query->whereNull('email_verified_at');
        }

        return view('admin.users.index', ['users' => $query->orderBy($filters['sort'] ?? 'name', $filters['direction'] ?? 'asc')->orderBy('id')->paginate((int) ($filters['per_page'] ?? 20))->withQueryString(), 'roles' => Role::orderBy('name')->get()]);
    }

    public function overview()
    {
        return view('admin.users.dashboard', ['total' => User::count(), 'active' => User::where('is_active', true)->count(), 'suspended' => User::whereNotNull('suspended_at')->where('is_active', false)->count(), 'pending' => StaffInvitation::whereNull('accepted_at')->whereNull('revoked_at')->whereNull('expired_at')->where('expires_at', '>', now())->count()]);
    }

    private function roles()
    {
        return Role::where('guard_name', 'web')->where('name', '!=', 'Super Admin')->with('permissions')->orderBy('name')->get()->filter(fn ($role) => Rbac::isSuper(auth()->user()) || $role->permissions->every(fn ($p) => Rbac::assigned(auth()->user(), $p->name)));
    }

    public function create()
    {
        return view('admin.users.form', ['member' => new User, 'roles' => $this->roles()]);
    }

    public function show(User $user)
    {
        return view('admin.users.show', ['member' => $user->load('roles'), 'invitation' => StaffInvitation::where('accepted_user_id', $user->id)->latest('id')->first()]);
    }

    public function edit(Request $request, User $user)
    {
        Gate::authorize('update', $user);
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($user);
        }

        return view('admin.users.form', ['member' => $user->load('roles'), 'roles' => $this->roles()]);
    }

    private function data(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255', 'email' => 'required|email|max:255|unique:users,email'.($user ? ','.$user->id : ''), 'phone' => 'nullable|string|max:32',
            'file_path' => 'nullable|image|mimes:jpg,jpeg,png,gif,webp|extensions:jpg,jpeg,png,gif,webp|max:2048', 'remove_photo' => 'sometimes|boolean',
            'password' => [$user ? 'nullable' : 'required', Password::defaults()],
            'role_ids' => 'sometimes|array', 'role_ids.*' => 'integer|distinct|exists:roles,id', 'assign_roles' => 'sometimes|boolean',
            'is_admin' => 'prohibited', 'is_active' => 'prohibited', 'rbac_managed' => 'prohibited', 'auth_version' => 'prohibited', 'roles' => 'prohibited', 'permissions' => 'prohibited', 'suspended_at' => 'prohibited', 'pending_email' => 'prohibited', 'pending_email_expires_at' => 'prohibited', 'last_login_at' => 'prohibited',
        ]);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        if ($request->boolean('assign_roles')) {
            $data['role_ids'] = $data['role_ids'] ?? [];
        }
        unset($data['file_path'], $data['assign_roles']);

        return $data;
    }

    public function store(Request $request, UserAccounts $accounts)
    {
        $user = $accounts->create($request->user(), (string) $request->session()->get('auth_version'), $this->data($request), $request->file('file_path'));

        return $request->expectsJson() || $request->ajax() ? response()->json(['success' => true, 'message' => 'User created successfully', 'user' => $user]) : redirect()->route('users.show', $user)->with('success', 'Staff account created.');
    }

    public function update(Request $request, User $user, UserAccounts $accounts)
    {
        Gate::authorize('update', $user);
        $accounts->update($request->user(), $user, (string) $request->session()->get('auth_version'), $this->data($request, $user), $request->file('file_path'));

        return $request->expectsJson() || $request->ajax() ? response()->json(['success' => true, 'message' => 'User updated successfully.']) : redirect()->route('users.show', $user)->with('success', 'Details saved. Email changes require ownership confirmation.');
    }

    public function setStatus(Request $request, User $user, StaffLifecycle $lifecycle)
    {
        $data = $request->validate(['status' => 'required|in:active,inactive,suspended']);
        $lifecycle->status($request->user(), (string) $request->session()->get('auth_version'), $user, $data['status']);

        return back()->with('success', 'Account status updated; previous sessions revoked.');
    }

    public function activity(User $user)
    {
        return view('admin.users.activity', ['member' => $user, 'logs' => DB::table('security_audit_logs')->where('subject', 'user:'.$user->id)->orderByDesc('id')->paginate(25)]);
    }

    public function destroy(Request $request, User $user, UserAccounts $accounts)
    {
        Gate::authorize('delete', $user);
        $accounts->delete($request->user(), $user, (string) $request->session()->get('auth_version'));

        return redirect()->route('users.index')->with('success', 'User deleted successfully.');
    }
}
