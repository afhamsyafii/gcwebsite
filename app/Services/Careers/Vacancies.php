<?php

namespace App\Services\Careers;

use App\Models\Career;
use App\Models\User;
use App\Security\Rbac;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Vacancies
{
    public function save(User $snapshot, string $epoch, ?int $id, array $data, ?string $version = null): Career
    {
        return Rbac::mutate(function () use ($snapshot, $epoch, $id, $data, $version) {
            $actor = Access::actor($snapshot, $epoch, $id ? 'careers.update' : 'careers.create');
            $c = $id ? Career::whereKey($id)->lockForUpdate()->firstOrFail() : new Career;
            if ($id) {
                Access::unchanged($c, $version ?? '');
            }
            if (! $id) {
                $c->uuid = Str::uuid();
                $base = Str::slug($data['career_title']);
                if ($base === '') {
                    throw ValidationException::withMessages(['career_title' => 'Use a title with a valid URL representation.']);
                }
                $c->slug = substr($base, 0, 180).'-'.Str::lower(Str::random(12));
            }
            $c->fill(Arr::only($data, ['career_title', 'career_description', 'employment_type', 'work_type', 'status']))->save();
            Rbac::audit($id ? 'career.updated' : 'career.created', 'career:'.$c->id, ['status' => $c->status], $actor->id);

            return $c;
        });
    }

    public function delete(User $snapshot, string $epoch, int $id, string $version): void
    {
        Rbac::mutate(function () use ($snapshot, $epoch, $id, $version) {
            $actor = Access::actor($snapshot, $epoch, 'careers.delete');
            $c = Career::whereKey($id)->lockForUpdate()->firstOrFail();
            Access::unchanged($c, $version);
            if ($c->applications()->exists()) {
                throw ValidationException::withMessages(['career' => 'This vacancy has historical applications. Close it instead of deleting it.']);
            }
            $c->delete();
            Rbac::audit('career.deleted', 'career:'.$id, [], $actor->id);
        });
    }
}
