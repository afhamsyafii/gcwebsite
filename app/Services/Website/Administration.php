<?php

namespace App\Services\Website;

use App\Models\Product;
use App\Models\User;
use App\Security\Rbac;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

final class Administration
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

    public static function version(Model $model): string
    {
        $values = $model->getRawOriginal();
        if ($model instanceof Product) {
            $values['features'] = $model->features()->orderBy('id')->get(['id', 'feature_title', 'sort_order'])->toArray();
        }
        ksort($values);

        return hash('sha256', json_encode($values, JSON_THROW_ON_ERROR));
    }
}
