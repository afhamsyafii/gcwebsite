<?php

namespace App\Services\Seo;

use App\Models\SeoEntry;
use App\Models\SeoSetting;
use App\Models\User;
use App\Security\Rbac;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

class SeoAdministration
{
    public static function version(?Model $record): string
    {
        return hash('sha256', json_encode($record?->values, JSON_THROW_ON_ERROR));
    }

    public function save(User $snapshot, string $epoch, ?string $reference, array $values, string $version): void
    {
        Rbac::mutate(function () use ($snapshot, $epoch, $reference, $values, $version) {
            $actor = Rbac::actor($snapshot, $epoch);
            Gate::forUser($actor)->authorize('admin');
            Gate::forUser($actor)->authorize('settings.update');
            if ($reference !== null) {
                abort_unless(app(ContentCatalog::class)->find($reference), 404);
            }
            $record = $reference === null ? SeoSetting::whereKey(1)->lockForUpdate()->first() : SeoEntry::where('reference', $reference)->lockForUpdate()->first();
            abort_unless(hash_equals(self::version($record), $version), 409, 'SEO settings changed. Reload the form before saving.');
            $record ??= $reference === null ? (new SeoSetting)->forceFill(['id' => 1]) : new SeoEntry(['reference' => $reference]);
            $record->values = $values;
            $record->save();
            Rbac::audit($reference === null ? 'seo.settings.updated' : 'seo.entry.updated', $reference ?? 'seo:global', ['fields' => array_keys($values)], $actor->id);
        });
    }
}
