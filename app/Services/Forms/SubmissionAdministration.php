<?php

namespace App\Services\Forms;

use App\Models\CustomForm;
use App\Models\FormDelivery;
use App\Models\FormSubmission;
use App\Models\User;
use App\Security\Rbac;

class SubmissionAdministration
{
    public function lock(int $id): FormSubmission
    {
        $initial = FormSubmission::findOrFail($id);
        CustomForm::withTrashed()->whereKey($initial->form_id)->lockForUpdate()->firstOrFail();

        return FormSubmission::whereKey($id)->lockForUpdate()->firstOrFail();
    }

    public function update(User $snapshot, string $epoch, int $id, array $data, int $version): void
    {
        Rbac::mutate(function () use ($snapshot, $epoch, $id, $data, $version) {
            $actor = FormAccess::actor($snapshot, $epoch, 'submissions.view', 'submissions.update');
            $s = $this->lock($id);
            abort_if($s->anonymized_at || $s->anonymization_pending_at, 409, 'Submission is anonymized or awaiting private-file cleanup.');
            abort_unless($s->version === $version, 409, 'Submission changed. Reload before saving.');
            $s->fill($data);
            $s->reviewed_by = $actor->id;
            $s->reviewed_at = $data['status'] === 'new' ? null : now();
            $s->version++;
            $s->save();
            Rbac::audit('form-submission.updated', 'submission:'.$id, ['status' => $s->status], $actor->id);
        });
    }

    public function anonymize(User $snapshot, string $epoch, int $id): bool
    {
        Rbac::mutate(function () use ($snapshot, $epoch, $id) {
            $actor = FormAccess::actor($snapshot, $epoch, 'submissions.view', 'submissions.anonymize');
            $s = $this->lock($id);
            if ($s->anonymized_at) {
                return;
            }
            $this->mark($s, $actor->id);
        });

        return $this->complete($id);
    }

    public function mark(FormSubmission $s, ?int $actor = null): void
    {
        // Caller holds the RBAC, form and submission locks.
        if (! $s->anonymization_pending_at) {
            $s->anonymization_pending_at = now();
            $s->status = 'archived';
            $s->version++;
            $s->save();
            FormDelivery::where('form_submission_id', $s->id)->delete();
            Rbac::audit('form-submission.purge-requested', 'submission:'.$s->id, [], $actor);
        }
    }

    public function complete(int $id): bool
    {
        $s = FormSubmission::findOrFail($id);
        if ($s->anonymized_at) {
            return true;
        }
        if (! $s->anonymization_pending_at) {
            return false;
        }
        $files = app(PrivateFiles::class);
        if (! $files->remove($files->prefix($s->form_id, $s->idempotency_key))) {
            return false;
        }
        Rbac::mutate(function () use ($id) {
            $s = $this->lock($id);
            if (! $s->anonymization_pending_at || $s->anonymized_at) {
                return;
            }
            $s->values = [];
            $s->files = [];
            $s->internal_notes = null;
            $s->reviewed_by = null;
            $s->reviewed_at = null;
            $s->anonymized_at = now();
            $s->anonymization_pending_at = null;
            $s->version++;
            $s->save();
            FormDelivery::where('form_submission_id', $s->id)->delete();
            Rbac::audit('form-submission.anonymized', 'submission:'.$id, []);
        });

        return true;
    }
}
