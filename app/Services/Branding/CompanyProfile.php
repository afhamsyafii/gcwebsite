<?php

namespace App\Services\Branding;

use App\Models\CompanyDetails;
use App\Models\User;
use App\Security\Rbac;
use App\Services\Website\Administration;
use App\Services\Website\ProcessingFailure;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;

final class CompanyProfile
{
    public const TEXT = ['company_name', 'brand_name', 'email', 'phone', 'address', 'operating_hour', 'meta_description', 'meta_keywords', 'map_embed', 'facebook', 'tiktok', 'instagram', 'youtube'];

    public static function version(?CompanyDetails $company): string
    {
        return $company ? Administration::version($company) : 'new';
    }

    public function current(bool $lock = false): ?CompanyDetails
    {
        $q = CompanyDetails::orderBy('id')->limit(2);
        $rows = ($lock ? $q->lockForUpdate() : $q)->get();
        abort_if($rows->count() > 1, 409, 'Multiple company profiles require review before saving. No records were changed.');

        return $rows->first();
    }

    private function unchanged(?CompanyDetails $current, string $expected): void
    {
        abort_unless(hash_equals(self::version($current), $expected), 409, 'Company settings changed. Reload and review before saving.');
    }

    public function save(User $snapshot, string $epoch, string $version, array $data, array $files = []): CompanyDetails
    {
        Rbac::mutate(function () use ($snapshot, $epoch, $version) {
            Administration::actor($snapshot, $epoch, 'settings.update');
            $this->unchanged($this->current(true), $version);
        });
        $uploads = app(Uploads::class);
        $prepared = $uploads->prepare($files);
        try {
            return Rbac::mutate(function () use ($snapshot, $epoch, $version, $data, $prepared, $uploads) {
                $actor = Administration::actor($snapshot, $epoch, 'settings.update');
                // The existing RBAC singleton-row lock serializes first creation
                // even when no company row exists; an empty-row lock alone cannot.
                $current = $this->current(true);
                $this->unchanged($current, $version);
                $uploads->verify($prepared);
                $creating = $current === null;
                $current ??= new CompanyDetails;
                $current->fill(Arr::only($data, self::TEXT));
                foreach ($prepared as $field => $p) {
                    $current->$field = $p['path'];
                }
                $current->save();
                Rbac::audit($creating ? 'company.created' : 'company.updated', 'company:'.$current->id, ['fields' => array_values(array_unique([...array_keys(Arr::only($data, self::TEXT)), ...array_keys($prepared)]))], $actor->id);

                return $current->fresh();
            });
        } catch (QueryException) {
            throw new ProcessingFailure('Company settings were not saved. Existing branding is retained.');
        }
    }
}
