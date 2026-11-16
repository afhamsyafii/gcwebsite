<?php

namespace App\Policies;

use App\Models\User;
use App\Security\Rbac;

class UserPolicy
{
    private function dominates(User $actor, User $target): bool
    {
        if (Rbac::isSuper($actor)) {
            return true;
        }
        if (Rbac::hasSuperRole($target)) {
            return false;
        }
        foreach (Rbac::catalog() as $permission) {
            if ((Rbac::allows($target, $permission) || Rbac::assigned($target, $permission)) && ! Rbac::allows($actor, $permission)) {
                return false;
            }
        }

        return true;
    }

    public function update(User $actor, User $target): bool
    {
        return Rbac::allows($actor, 'users.update') && $this->dominates($actor, $target);
    }

    public function delete(User $actor, User $target): bool
    {
        return $actor->id !== $target->id && Rbac::allows($actor, 'users.delete') && $this->dominates($actor, $target);
    }
}
