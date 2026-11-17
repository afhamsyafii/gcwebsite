<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Security\Rbac;
use App\Services\RbacAdministration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AccessController extends Controller
{
    public function index()
    {
        return view('admin.access.roles', ['roles' => Role::withCount('users')->with('permissions')->orderBy('name')->paginate(20)]);
    }

    public function create()
    {
        return view('admin.access.role-form', ['role' => new Role, 'selected' => []]);
    }

    public function edit(Role $role)
    {
        abort_if($role->name === 'Super Admin', 403);

        return view('admin.access.role-form', ['role' => $role, 'selected' => $role->permissions()->pluck('name')->all()]);
    }

    private function validated(Request $request, ?Role $role = null): array
    {
        $request->merge(['permissions' => $request->input('permissions', [])]);

        return $request->validate(['name' => ['required', 'string', 'max:100', Rule::notIn(['Super Admin']), Rule::unique('roles')->where('guard_name', 'web')->ignore($role?->id)], 'description' => 'nullable|string|max:2000', 'permissions' => 'sometimes|array', 'permissions.*' => ['string', Rule::in(Rbac::catalog())], 'guard_name' => 'prohibited', 'is_system' => 'prohibited']);
    }

    public function store(Request $r, RbacAdministration $service)
    {
        $service->role($r->user(), null, $this->validated($r));

        return redirect()->route('access.roles')->with('success', 'Role created.');
    }

    public function update(Request $r, Role $role, RbacAdministration $service)
    {
        $service->role($r->user(), $role, $this->validated($r, $role));

        return redirect()->route('access.roles')->with('success', 'Role updated; affected sessions revoked.');
    }

    public function destroy(Request $r, Role $role, RbacAdministration $service)
    {
        $service->delete($r->user(), $role);

        return back()->with('success', 'Role deleted.');
    }

    public function users(Request $r)
    {
        $query = User::with('roles')->orderBy('name');
        if ($r->filled('search')) {
            $query->where(fn ($q) => $q->where('name', 'like', '%'.substr($r->string('search'), 0, 100).'%')->orWhere('email', 'like', '%'.substr($r->string('search'), 0, 100).'%'));
        }

        return view('admin.access.users', ['users' => $query->paginate(20)->withQueryString()]);
    }

    public function assignment(User $user)
    {
        Gate::authorize('update', $user);

        return view('admin.access.assignment', ['member' => $user, 'roles' => Role::with('permissions')->where('name', '!=', 'Super Admin')->where('guard_name', 'web')->orderBy('name')->get()]);
    }

    public function assign(Request $r, User $user, RbacAdministration $service)
    {
        $r->merge(['roles' => $r->input('roles', [])]);
        $data = $r->validate(['roles' => 'present|array', 'roles.*' => ['integer', 'distinct', Rule::exists('roles', 'id')->where('guard_name', 'web')], 'cms_access' => 'required|boolean', 'is_active' => 'required|boolean', 'is_admin' => 'prohibited', 'auth_version' => 'prohibited', 'rbac_managed' => 'prohibited', 'permissions' => 'prohibited']);
        $service->assign($r->user(), $user, $data);

        return redirect()->route('access.users')->with('success', 'Assignment saved; sessions revoked.');
    }

    public function audit()
    {
        return view('admin.access.audit', ['logs' => DB::table('security_audit_logs')->orderByDesc('id')->paginate(30)]);
    }
}
