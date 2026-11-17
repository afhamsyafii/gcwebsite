<?php

namespace App\Security\Relations;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class RbacBelongsToMany extends BelongsToMany
{
    use GuardsRbacWrites;
}
