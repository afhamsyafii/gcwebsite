<?php

namespace App\Services\Forms;

use App\Models\User;
use App\Security\Rbac;
use Illuminate\Support\Facades\Gate;

class FormAccess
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

    public static function recipients(?array $ids = null)
    {
        return User::where('is_active', true)->where('is_admin', true)
            ->when($ids !== null, fn ($q) => $q->whereIn('id', $ids))->orderBy('name')->get()
            ->filter(fn ($user) => Gate::forUser($user)->allows('admin') && Gate::forUser($user)->allows('submissions.view'));
    }
}
