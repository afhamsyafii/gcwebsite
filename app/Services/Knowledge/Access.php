<?php

namespace App\Services\Knowledge;

use App\Models\User;
use App\Security\Rbac;
use Illuminate\Support\Facades\Gate;

class Access
{
    public static function actor(User $snapshot, string $epoch, string ...$permissions): User
    {
        $actor = Rbac::actor($snapshot, $epoch);
        Gate::forUser($actor)->authorize('admin');
        foreach ($permissions as $permission) {
            Gate::forUser($actor)->authorize($permission);
        }

        return $actor;
    }
}
