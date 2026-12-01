<?php

namespace App\Security;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class Rbac
{
    public static bool $bootstrap = false;

    private const CLIENT_FILE_PERMISSIONS = ['clients.download', 'clients.publish'];

    private static int $mutationDepth = 0;

    public static function state(bool $lock = false): object
    {
        $query = DB::table('rbac_state')->orderBy('id')->limit(2);
        $rows = ($lock ? $query->lockForUpdate() : $query)->get();
        $state = $rows->first();
        $boolean = static fn ($v) => in_array($v, [0, 1, '0', '1', false, true], true);
        if ($rows->count() !== 1 || (int) $state->id !== 1 || ! $boolean($state->enforced) || ! $boolean($state->bootstrapped) || ($state->enforced && ! $state->bootstrapped)) {
            throw new \RuntimeException('RBAC state is missing or invalid. Restore reviewed state under maintenance.');
        }

        return $state;
    }

    public static function lock(): object
    {
        return self::state(true);
    }

    public static function available(): bool
    {
        try {
            $state = self::state();

            $supers = self::activeSupers();

            return $state->bootstrapped ? $supers > 0 : $supers === 0;
        } catch (QueryException|\RuntimeException $e) {
            report($e);

            return false;
        }
    }

    // Trusted internal boundary. Only reviewed services/CLI and model deletion enter it.
    public static function mutate(callable $operation): mixed
    {
        return DB::transaction(function () use ($operation) {
            self::lock();
            self::$mutationDepth++;
            try {
                return $operation();
            } finally {
                self::$mutationDepth--;
            }
        });
    }

    public static function assertMutation(): void
    {
        if (self::$mutationDepth < 1) {
            throw ValidationException::withMessages(['roles' => 'Use the reviewed RBAC administration service or CLI.']);
        }
    }

    public static function actor(User $snapshot, ?string $version = null): User
    {
        $actor = User::whereKey($snapshot->id)->lockForUpdate()->first();
        if (! $actor || ! $actor->is_active || ! hash_equals((string) $actor->auth_version, $version ?? (string) $snapshot->auth_version)) {
            throw new AuthenticationException('Security state changed. Sign in again.');
        }

        return $actor;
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
        if (! $user->is_active || ! $user->is_admin || ! self::available() || ! in_array($permission, self::catalog(), true)) {
            return false;
        }
        if (self::isSuper($user)) {
            return true;
        }
        // RBAC administration and new CMS module capabilities always require explicit grants.
        if (in_array($permission, self::CLIENT_FILE_PERMISSIONS, true)
            || in_array(explode('.', $permission)[0], ['roles', 'permissions', 'audit', 'forms', 'submissions', 'recaptcha', 'knowledge', 'faqs', 'accomplishments', 'corporate_profile'])) {
            return self::assigned($user, $permission);
        }
        if (! $user->rbac_managed && ! self::state()->enforced) {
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
        if (self::state()->bootstrapped && self::activeSupers() < 1) {
            throw ValidationException::withMessages(['roles' => 'At least one active Super Admin must remain.']);
        }
    }

    public static function revoke(User $user): void
    {
        $user->forceFill(['auth_version' => Str::random(64), 'remember_token' => Str::random(60)])->save();
        Password::deleteToken($user);
    }

    public static function audit(string $action, string $subject, array $changes, ?int $actorId = null): void
    {
        DB::table('security_audit_logs')->insert(['actor_id' => $actorId ?? auth()->id(), 'action' => $action, 'subject' => $subject, 'changes' => json_encode($changes, JSON_THROW_ON_ERROR), 'ip' => app()->runningInConsole() ? null : request()->ip(), 'created_at' => now()]);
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
        self::assertMutation();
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
                'Administrator' => array_values(array_filter(self::catalog(), fn ($p) => ! in_array(explode('.', $p)[0], ['roles', 'permissions', 'audit', 'forms', 'submissions', 'recaptcha', 'knowledge', 'faqs', 'corporate_profile']))),
                'Editor' => array_values(array_filter(self::catalog(), fn ($p) => in_array(explode('.', $p)[0], ['dashboard', 'pages', 'services', 'products', 'menus', 'insights', 'careers', 'partners', 'clients', 'institutions', 'employees', 'notifications', 'accomplishments']))),
                'Author' => ['dashboard.view', 'pages.view', 'pages.create', 'insights.view', 'insights.create', 'notifications.view'],
                default => ['dashboard.view', 'pages.view', 'services.view', 'products.view', 'insights.view'],
            };
            $role->syncPermissions($name === 'Super Admin' ? $permissions : array_values(array_diff($permissions, self::CLIENT_FILE_PERMISSIONS)));
        }
    }
}
