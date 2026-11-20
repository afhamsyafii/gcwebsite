<?php

namespace App\Services\Careers;

use App\Models\Career;
use App\Models\User;
use App\Security\Rbac;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

class Access
{
    public static function actor(User $snapshot, string $epoch, string $permission): User
    {
        $u = Rbac::actor($snapshot, $epoch);
        Gate::forUser($u)->authorize('admin');
        Gate::forUser($u)->authorize($permission);

        return $u;
    }

    public static function version(Model $m): string
    {
        $v = $m->getRawOriginal();
        if ($m instanceof Career) {
            unset($v['applications_count']);
        }
        ksort($v);

        return hash('sha256', json_encode($v, JSON_THROW_ON_ERROR));
    }

    public static function unchanged(Model $m, string $version): void
    {
        abort_unless(hash_equals(self::version($m), $version), 409, 'Record changed. Reload before saving.');
    }
}
