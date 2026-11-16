<?php

namespace App\Security;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;

final class Rbac
{
    public static bool $bootstrap = false;

    public static function lock(): object
    {
        return DB::table('rbac_state')->where('id', 1)->lockForUpdate()->first();
    }

    public static function catalog(): array
    {
        $all = [];
        foreach (config('rbac.modules') as $module => $actions) {
            foreach ($actions as $action) {
                $all[] = "$module.$action";
            }
        }

        return $all;
    }

    public static function hasSuperRole(User $user): bool
    {
        return $user->roles()->where('name', 'Super Admin')->where('guard_name', 'web')->exists();
    }

    public static function isSuper(User $user): bool
    {
        return $user->is_admin && $user->is_active && $user->roles()->where('name', 'Super Admin')->where('guard_name', 'web')->exists();
    }

    public static function assigned(User $user, string $permission): bool
    {
        return DB::table('model_has_roles as mr')->join('role_has_permissions as rp', 'rp.role_id', '=', 'mr.role_id')->join('permissions as p', 'p.id', '=', 'rp.permission_id')
            ->where('mr.model_type', $user->getMorphClass())->where('mr.model_id', $user->id)->where('p.guard_name', 'web')->where('p.name', $permission)->exists();
    }

    public static function allows(User $user, string $permission): bool
    {
        if (! $user->is_active || ! $user->is_admin || ! in_array($permission, self::catalog(), true)) {
            return false;
        }
        if (self::isSuper($user)) {
            return true;
        }
        // RBAC administration is never grandfathered to legacy administrators.
        if (in_array(explode('.', $permission)[0], ['roles', 'permissions', 'audit'])) {
            return self::assigned($user, $permission);
        }
        if (! $user->rbac_managed && ! DB::table('rbac_state')->where('id', 1)->value('enforced')) {
            return true;
        }

        return self::assigned($user, $permission);
    }

    public static function activeSupers(): int
    {
        return User::where('is_active', true)->where('is_admin', true)->whereHas('roles', fn ($q) => $q->where('name', 'Super Admin')->where('guard_name', 'web'))->count();
    }

    public static function invariant(): void
    {
        if (DB::table('rbac_state')->where('id', 1)->value('bootstrapped') && self::activeSupers() < 1) {
            throw ValidationException::withMessages(['roles' => 'At least one active Super Admin must remain.']);
        }
    }

    public static function revoke(User $user): void
    {
        $user->forceFill(['auth_version' => Str::random(64), 'remember_token' => Str::random(60)])->save();
        Password::deleteToken($user);
    }

    public static function audit(string $action, string $subject, array $changes): void
    {
        DB::table('security_audit_logs')->insert(['actor_id' => auth()->id(), 'action' => $action, 'subject' => $subject, 'changes' => json_encode($changes, JSON_THROW_ON_ERROR), 'ip' => app()->runningInConsole() ? null : request()->ip(), 'created_at' => now()]);
    }

    public static function membershipEvent(object $event): void
    {
        if ($event->model instanceof User) {
            self::revoke($event->model);
        } elseif ($event->model instanceof Role) {
            foreach ($event->model->users()->get() as $user) {
                self::revoke($user);
            }
        }
        self::invariant();
        $payload = $event->rolesOrIds ?? $event->permissionsOrIds ?? [];
        $items = $payload instanceof Model ? [$payload] : (is_iterable($payload) ? $payload : [$payload]);
        $ids = [];
        foreach ($items as $item) {
            $ids[] = $item instanceof Model ? $item->getKey() : (is_scalar($item) ? $item : null);
        }
        self::audit(class_basename($event), 'rbac:'.$event->model->getKey(), ['model' => class_basename($event->model), 'role_or_permission_ids' => $ids]);
    }

    public static function install(): void
    {
        foreach (self::catalog() as $name) {
            Permission::findOrCreate($name, 'web');
        }
        foreach (['Super Admin', 'Administrator', 'Editor', 'Author', 'Viewer'] as $name) {
            if (Role::where('name', $name)->where('guard_name', 'web')->exists()) {
                continue;
            }
            $role = Role::create(['name' => $name, 'guard_name' => 'web', 'is_system' => true]);
            $permissions = match ($name) {
                'Super Admin' => self::catalog(),
                'Administrator' => array_values(array_filter(self::catalog(), fn ($p) => ! in_array(explode('.', $p)[0], ['roles', 'permissions', 'audit']))),
                'Editor' => array_values(array_filter(self::catalog(), fn ($p) => in_array(explode('.', $p)[0], ['dashboard', 'pages', 'services', 'products', 'menus', 'insights', 'careers', 'partners', 'clients', 'institutions', 'employees', 'notifications']))),
                'Author' => ['dashboard.view', 'pages.view', 'pages.create', 'insights.view', 'insights.create', 'notifications.view'],
                default => ['dashboard.view', 'pages.view', 'services.view', 'products.view', 'insights.view'],
            };
            $role->syncPermissions($permissions);
        }
    }
}
