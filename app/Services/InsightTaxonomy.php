<?php

namespace App\Services;

use App\Models\InsightCategory;
use App\Models\InsightTag;
use App\Models\User;
use App\Security\Rbac;
use App\Services\Website\Administration;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

final class InsightTaxonomy
{
    public function save(User $actor, string $epoch, InsightCategory|InsightTag $record, string $name, ?string $version = null): void
    {
        try {
            Rbac::mutate(function () use ($actor, $epoch, $record, $name, $version) {
                $updating = $record->exists;
                $actor = Administration::actor($actor, $epoch, $updating ? 'insights.update' : 'insights.create');
                $current = $updating ? $this->current($record, $version) : $record;
                $duplicate = $record->newQuery()->where('name', $name);
                if ($updating) {
                    $duplicate->whereKeyNot($current->getKey());
                }
                if ($duplicate->exists()) {
                    $this->duplicate();
                }

                $current->name = $name;
                $current->save();
                $subject = $this->subject($current);
                Rbac::audit($subject.($updating ? '.updated' : '.created'), $subject.':'.$current->id, [], $actor->id);
            });
        } catch (UniqueConstraintViolationException $error) {
            // The database remains authoritative for writers outside the CMS lock.
            $detail = $error->errorInfo[2] ?? '';
            if (str_contains($detail, $record->getTable().'.name') || str_contains($detail, $record->getTable().'_name_unique')) {
                $this->duplicate();
            }

            throw $error;
        }
    }

    public function delete(User $actor, string $epoch, InsightCategory|InsightTag $record, string $version): void
    {
        Rbac::mutate(function () use ($actor, $epoch, $record, $version) {
            $actor = Administration::actor($actor, $epoch, 'insights.delete');
            $current = $this->current($record, $version);
            if ($current->insights()->exists()) {
                throw ValidationException::withMessages(['taxonomy' => 'This item is still assigned to Insights. Remove the assignments before deleting it.']);
            }
            $current->delete();
            $subject = $this->subject($current);
            Rbac::audit($subject.'.deleted', $subject.':'.$current->id, [], $actor->id);
        });
    }

    private function current(InsightCategory|InsightTag $record, ?string $version): InsightCategory|InsightTag
    {
        $current = $record->newQuery()->whereKey($record->getKey())->lockForUpdate()->firstOrFail();
        abort_unless(is_string($version) && hash_equals(CmsPublishing::version($current), $version), 409, 'This item changed. Reload it before continuing.');

        return $current;
    }

    private function subject(InsightCategory|InsightTag $record): string
    {
        return $record instanceof InsightCategory ? 'insight_category' : 'insight_tag';
    }

    private function duplicate(): never
    {
        throw ValidationException::withMessages(['name' => 'This name is already in use.']);
    }
}
