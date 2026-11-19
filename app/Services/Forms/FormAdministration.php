<?php

namespace App\Services\Forms;

use App\Models\CustomForm;
use App\Models\User;
use App\Security\Rbac;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FormAdministration
{
    public function save(User $snapshot, string $epoch, ?int $id, array $data, array $fields, ?int $version): CustomForm
    {
        return Rbac::mutate(function () use ($snapshot, $epoch, $id, $data, $fields, $version) {
            $actor = FormAccess::actor($snapshot, $epoch, $id ? 'forms.update' : 'forms.create');
            $form = $id ? CustomForm::whereKey($id)->lockForUpdate()->firstOrFail() : new CustomForm;
            if ($form->status === 'published' || $data['status'] === 'published') {
                Gate::forUser($actor)->authorize('forms.publish');
            }
            if ($id) {
                abort_unless($version === $form->version, 409, 'Form changed. Reload before saving.');
            }
            $ids = $data['settings']['recipient_ids'] ?? [];
            if (FormAccess::recipients($ids)->count() !== count($ids)) {
                throw ValidationException::withMessages(['recipient_ids' => 'Choose currently authorized submission reviewers.']);
            }
            $form->fill($data);
            if (! $id) {
                $form->created_by = $actor->id;
            } else {
                $form->version++;
            }
            $form->updated_by = $actor->id;
            $form->save();
            $form->fields()->delete();
            foreach ($fields as $i => $field) {
                $form->fields()->create(['field_key' => $field['key'], 'type' => $field['type'], 'label' => $field['label'], 'sort_order' => $i, 'definition' => $field]);
            }
            Rbac::audit($id ? 'form.updated' : 'form.created', 'form:'.$form->id, ['version' => $form->version, 'status' => $form->status, 'fields' => count($fields)], $actor->id);

            return $form;
        });
    }

    public function duplicate(User $snapshot, string $epoch, int $id): CustomForm
    {
        return Rbac::mutate(function () use ($snapshot, $epoch, $id) {
            $actor = FormAccess::actor($snapshot, $epoch, 'forms.view', 'forms.create');
            $form = CustomForm::with('fields')->whereKey($id)->lockForUpdate()->firstOrFail();
            $copy = $form->replicate(['slug', 'submission_count', 'version']);
            $copy->slug = Str::limit($form->slug, 90, '').'-copy-'.Str::lower(Str::random(10));
            $copy->title = Str::limit($form->title, 240, '').' (copy)';
            $copy->status = 'draft';
            $copy->submission_count = 0;
            $copy->version = 1;
            $copy->created_by = $actor->id;
            $copy->updated_by = $actor->id;
            $copy->save();
            foreach ($form->fields as $field) {
                $new = $field->replicate();
                $new->form_id = $copy->id;
                $new->save();
            }
            Rbac::audit('form.duplicated', 'form:'.$copy->id, ['source_id' => $form->id], $actor->id);

            return $copy;
        });
    }

    public function archive(User $snapshot, string $epoch, int $id, int $version): void
    {
        Rbac::mutate(function () use ($snapshot, $epoch, $id, $version) {
            $actor = FormAccess::actor($snapshot, $epoch, 'forms.archive');
            $form = CustomForm::whereKey($id)->lockForUpdate()->firstOrFail();
            if ($form->status === 'published') {
                Gate::forUser($actor)->authorize('forms.publish');
            }
            abort_unless($version === $form->version, 409, 'Form changed. Reload before archiving.');
            $form->delete();
            Rbac::audit('form.archived', 'form:'.$form->id, [], $actor->id);
        });
    }
}
