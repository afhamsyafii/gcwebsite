<?php

namespace App\Services\Website;

use App\Models\Institution;
use App\Models\Partner;
use App\Models\User;
use App\Security\Rbac;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

final class OrganisationLogoAdministration
{
    public function __construct(private PublicImageUploads $uploads) {}

    public function save(User $actor, string $epoch, Institution|Partner $record, string $name, ?UploadedFile $file, ?string $version): void
    {
        $module = $record->getTable();
        $action = $record->exists ? 'update' : 'create';
        $permission = $module.'.'.$action;
        Gate::forUser($actor)->authorize($permission);

        $folder = $record instanceof Institution ? OrganisationLogoFiles::INSTITUTION_FOLDER : OrganisationLogoFiles::PARTNER_FOLDER;
        $prepared = $file ? $this->uploads->prepare(['file_path' => $file], ['file_path' => $folder]) : [];
        try {
            Rbac::mutate(function () use ($actor, $epoch, $record, $version, $permission, $action, $module, $name, $prepared) {
                $actor = Administration::actor($actor, $epoch, $permission);
                $current = $record->exists ? $this->current($record, $version) : $record;
                $subject = Str::singular($module);
                $current->fill([$subject.'_name' => $name] + $prepared)->save();
                Rbac::audit($subject.($action === 'create' ? '.created' : '.updated'), $subject.':'.$current->getKey(), [
                    'logo_replaced' => isset($prepared['file_path']),
                ], $actor->id);
            });
        } catch (\Throwable $error) {
            $this->uploads->discard($prepared);
            throw $error;
        }
        // Existing public URLs may be embedded outside these records. Retain prior files for reviewed reconciliation.
    }

    public function delete(User $actor, string $epoch, Institution|Partner $record, string $version): void
    {
        $module = $record->getTable();
        Gate::forUser($actor)->authorize($module.'.delete');
        Rbac::mutate(function () use ($actor, $epoch, $record, $module, $version) {
            $actor = Administration::actor($actor, $epoch, $module.'.delete');
            $current = $this->current($record, $version);
            $current->delete();
            $subject = Str::singular($module);
            Rbac::audit($subject.'.deleted', $subject.':'.$current->getKey(), [], $actor->id);
        });
    }

    private function current(Institution|Partner $record, ?string $version): Institution|Partner
    {
        $current = $record->newQuery()->whereKey($record->getKey())->lockForUpdate()->first();
        abort_unless($current && is_string($version) && hash_equals(Administration::version($current), $version), 409, 'The logo record changed. Reload it before continuing.');

        return $current;
    }
}
