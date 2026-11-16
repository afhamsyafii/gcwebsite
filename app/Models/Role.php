<?php

namespace App\Models;

use App\Security\Rbac;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Role extends \Spatie\Permission\Models\Role
{
    protected $guarded = ['id'];

    protected $casts = ['is_system' => 'boolean'];

    public function syncPermissions(...$permissions)
    {
        return DB::transaction(function () use ($permissions) {
            Rbac::lock();

            return parent::syncPermissions(...$permissions);
        });
    }

    public function givePermissionTo(...$permissions)
    {
        return DB::transaction(function () use ($permissions) {
            Rbac::lock();

            return parent::givePermissionTo(...$permissions);
        });
    }

    public function revokePermissionTo($permission)
    {
        return DB::transaction(function () use ($permission) {
            Rbac::lock();

            return parent::revokePermissionTo($permission);
        });
    }

    public function delete()
    {
        return DB::transaction(function () {
            Rbac::lock();
            if ($this->users()->exists()) {
                throw ValidationException::withMessages(['role' => 'Assigned roles cannot be deleted.']);
            }
            if ($this->is_system) {
                throw ValidationException::withMessages(['role' => 'System roles cannot be deleted.']);
            }

            return parent::delete();
        });
    }

    protected static function booted(): void
    {
        static::updated(function (Role $role) {
            foreach ($role->users()->get() as $user) {
                Rbac::revoke($user);
            }
            Rbac::audit('role.metadata', 'role:'.$role->id, ['name' => $role->name, 'description' => $role->description]);
        });
        static::updating(function (Role $role) {
            if ($role->getOriginal('is_system') && $role->isDirty(['name', 'guard_name', 'is_system'])) {
                throw ValidationException::withMessages(['role' => 'System identity is protected.']);
            }
        });
    }
}
