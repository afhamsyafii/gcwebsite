<?php

namespace App\Security\Relations;

use Illuminate\Database\Eloquent\Relations\MorphToMany;

class RbacMorphToMany extends MorphToMany
{
    use GuardsRbacWrites;
}
