<?php

namespace App\Services\Website;

use App\Models\Product;
use App\Models\Service;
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
        if ($model instanceof Service) {
            $columns = ['id', 'kind', 'title', 'description', 'icon', 'sort_order'];
            $sections = $model->relationLoaded('sections') ? $model->sections : $model->sections()->get($columns);
            $values['sections'] = $sections->map(fn (Model $section) => $section->only($columns))->all();
            $linked = $model->relationLoaded('linkedFaqs') ? $model->linkedFaqs->modelKeys() : $model->linkedFaqs()->pluck('faqs.id')->all();
            sort($linked, SORT_NUMERIC);
            $values['linked_faqs'] = $linked;
        }
        ksort($values);

        return hash('sha256', json_encode($values, JSON_THROW_ON_ERROR));
    }
}
