<?php

namespace App\Security\Relations;

use App\Security\Rbac;

trait GuardsRbacWrites
{
    public function attach($ids, array $attributes = [], $touch = true)
    {
        Rbac::assertMutation();

        return parent::attach($ids, $attributes, $touch);
    }

    public function detach($ids = null, $touch = true)
    {
        Rbac::assertMutation();

        return parent::detach($ids, $touch);
    }

    public function updateExistingPivot($id, array $attributes, $touch = true)
    {
        Rbac::assertMutation();

        return parent::updateExistingPivot($id, $attributes, $touch);
    }
}
