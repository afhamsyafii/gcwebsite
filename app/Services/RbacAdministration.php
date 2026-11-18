<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use App\Security\Rbac;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RbacAdministration
{
    private function subset(User $actor, array $permissions): void
    {
        foreach ($permissions as $permission) {
            abort_unless(Rbac::isSuper($actor) || Rbac::assigned($actor, $permission), 403);
        }
    }

    public function role(User $actor, ?Role $role, array $data): Role
    {
        return Rbac::mutate(function () use ($actor, $role, $data) {
            Rbac::lock();
            $actor = Rbac::actor($actor);
            Gate::forUser($actor)->authorize('roles.manage');
            Gate::forUser($actor)->authorize('permissions.manage');
            $role = $role?->fresh();
            abort_if($role?->name === 'Super Admin', 403);
            if ($role && ! Rbac::isSuper($actor) && $role->users()->whereKey($actor->id)->exists()) {
                abort(403, 'Cannot change your own security role.');
            }
            if ($role) {
                $this->subset($actor, $role->permissions()->pluck('name')->all());
            }
            $this->subset($actor, $data['permissions'] ?? []);
            if (Role::where('guard_name', 'web')->where('name', $data['name'])->when($role, fn ($q) => $q->whereKeyNot($role->id))->exists()) {
                throw ValidationException::withMessages(['name' => 'This role name is already in use.']);
            }
            $before = $role ? array_merge($role->only(['id', 'name', 'description']), ['permissions' => $role->permissions()->pluck('name')->all()]) : null;
            $role ??= new Role(['guard_name' => 'web']);
            if ($role->is_system && $role->name !== $data['name']) {
                throw ValidationException::withMessages(['name' => 'System role names are protected.']);
            }
            $role->fill(['name' => $data['name'], 'description' => $data['description'] ?? null])->save();
            $role->syncPermissions($data['permissions'] ?? []);
            Rbac::audit('role.saved', 'role:'.$role->id, ['before' => $before, 'after' => $role->only(['name', 'description']), 'permissions' => $data['permissions'] ?? []], $actor->id);

            return $role;
        });
    }

    public function delete(User $actor, Role $role): void
    {
        Rbac::mutate(function () use ($actor, $role) {
            Rbac::lock();
            $actor = Rbac::actor($actor);
            Gate::forUser($actor)->authorize('roles.manage');
            $role = $role->fresh();
            $this->subset($actor, $role->permissions()->pluck('name')->all());
            if ($role->users()->exists()) {
                throw ValidationException::withMessages(['role' => 'Remove or replace user assignments before deleting a role.']);
            }
            $name = $role->name;
            $role->delete();
            Rbac::audit('role.deleted', 'role:'.$role->id, ['name' => $name], $actor->id);
        });
    }

    public function assign(User $actor, User $target, array $data): void
    {
        Rbac::mutate(function () use ($actor, $target, $data) {
            Rbac::lock();
            $actor = Rbac::actor($actor);
            Gate::forUser($actor)->authorize('roles.manage');
            $target = $target->fresh();
            Gate::forUser($actor)->authorize('update', $target);
            abort_if($actor->id === $target->id || $target->roles()->where('name', 'Super Admin')->exists(), 403);
            $roles = Role::whereIn('id', $data['roles'] ?? [])->where('guard_name', 'web')->get();
            if ($roles->count() !== count(array_unique($data['roles'] ?? []))) {
                throw ValidationException::withMessages(['roles' => 'Selected roles changed. Reload and retry.']);
            }
            abort_if($roles->contains('name', 'Super Admin'), 403);
            $this->subset($actor, $target->roles()->with('permissions')->get()->flatMap(fn ($r) => $r->permissions->pluck('name'))->all());
            $this->subset($actor, $roles->flatMap(fn ($r) => $r->permissions()->pluck('name'))->all());
            $before = ['roles' => $target->roles()->pluck('name')->all(), 'cms_access' => $target->is_admin, 'active' => $target->is_active];
            $target->syncRoles($roles);
            $target->forceFill(['is_admin' => (bool) ($data['cms_access'] ?? false), 'is_active' => (bool) ($data['is_active'] ?? false), 'rbac_managed' => true])->save();
            Rbac::revoke($target);
            Rbac::audit('user.roles', 'user:'.$target->id, ['before' => $before, 'after' => ['roles' => $roles->pluck('name')->all(), 'cms_access' => $target->is_admin, 'active' => $target->is_active]], $actor->id);
        });
    }
}
