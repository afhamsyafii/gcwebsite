<?php

namespace App\Models;

use App\Security\Rbac;
use App\Security\Relations\HasGuardedRbacRelations;
use Illuminate\Validation\ValidationException;

class Permission extends \Spatie\Permission\Models\Permission
{
    use HasGuardedRbacRelations;

    public function save(array $options = [])
    {
        Rbac::assertMutation();
        if ($this->exists && $this->isDirty()) {
            throw ValidationException::withMessages(['permissions' => 'Permission definitions are code-controlled.']);
        }

        return parent::save($options);
    }

    public function delete()
    {
        throw ValidationException::withMessages(['permissions' => 'Permission definitions are code-controlled.']);
    }

    public function assignRole(...$roles)
    {
        throw ValidationException::withMessages(['permissions' => 'Use the reviewed role administration service.']);
    }

    public function syncRoles(...$roles)
    {
        return $this->assignRole(...$roles);
    }

    public function removeRole(...$roles)
    {
        return $this->assignRole(...$roles);
    }
}
