<?php

namespace App\Console\Commands;

use App\Models\CustomForm;
use App\Models\FormDelivery;
use App\Models\FormSubmission;
use App\Security\Rbac;
use App\Services\Forms\PrivateFiles;
use App\Services\Forms\SubmissionAdministration;
use App\Services\Forms\Submissions;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class FormMaintenance extends Command
{
    protected $signature = 'forms:maintenance {--apply : Apply reviewed retention, cleanup and pending outbox recovery}';

    protected $description = 'Preview or apply Forms retention, orphan cleanup and pending-delivery recovery';

    public function handle(): int
    {
        $apply = $this->option('apply');
        $failures = 0;
        $due = 0;
        foreach (FormSubmission::whereNull('anonymized_at')->with('form')->lazyById(100) as $s) {
            $expired = $s->form->retention_days && $s->submitted_at->lte(now()->subDays($s->form->retention_days));
            if (! $s->anonymization_pending_at && ! $expired) {
                continue;
            }$due++;
            if (! $apply) {
                continue;
            }
            try {
                Rbac::mutate(function () use ($s) {
                    $locked = app(SubmissionAdministration::class)->lock($s->id);
                    $f = $locked->form;
                    if ($locked->anonymized_at) {
                        return;
                    }
                    $expired = $f->retention_days && $locked->submitted_at->lte(now()->subDays($f->retention_days));
                    if ($locked->anonymization_pending_at || ($expired && $f->retention_action === 'anonymize')) {
                        app(SubmissionAdministration::class)->mark($locked);
                    } elseif ($expired && $locked->status !== 'archived') {
                        $locked->status = 'archived';
                        $locked->version++;
                        $locked->save();
                        Rbac::audit('form-submission.retained-archive', 'submission:'.$locked->id, []);
                    }
                });
                if (FormSubmission::find($s->id)?->anonymization_pending_at && ! app(SubmissionAdministration::class)->complete($s->id)) {
                    $failures++;
                }
            } catch (\Throwable) {
                $failures++;
            }
        }
        $orphans = 0;
        $disk = Storage::disk('form_uploads');
        foreach ($disk->directories('submissions') as $formDir) {
            $formId = basename($formDir);
            if (! ctype_digit($formId)) {
                continue;
            }
            foreach ($disk->directories($formDir) as $directory) {
                $key = basename($directory);
                if (! preg_match('/^[a-f0-9]{64}$/D', $key)) {
                    continue;
                }
                $files = $disk->allFiles($directory);
                $recent = false;
                foreach ($files as $file) {
                    if ($disk->lastModified($file) > now()->subDay()->timestamp) {
                        $recent = true;
                        break;
                    }
                }
                if ($recent || FormSubmission::where('form_id', $formId)->where('idempotency_key', $key)->exists()) {
                    continue;
                }
                $orphans++;
                if ($apply) {
                    try {
                        $ok = DB::transaction(function () use ($formId, $key, $directory) {
                            CustomForm::withTrashed()->whereKey($formId)->lockForUpdate()->first();
                            if (FormSubmission::where('form_id', $formId)->where('idempotency_key', $key)->exists()) {
                                return true;
                            }

                            return app(PrivateFiles::class)->remove($directory);
                        });
                        if (! $ok) {
                            $failures++;
                        }
                    } catch (\Throwable) {
                        $failures++;
                    }
                }
            }
        }
        $pending = FormDelivery::where('status', 'pending')->count();
        if ($apply) {
            FormDelivery::where('status', 'sending')->where('updated_at', '<', now()->subMinutes(10))->update(['status' => 'uncertain']);
            foreach (FormDelivery::where('status', 'pending')->lazyById(100) as $d) {
                if (! app(Submissions::class)->dispatch($d)) {
                    $failures++;
                }
            }
        }
        $this->info(($apply ? 'Applied' : 'Preview').": retention candidates=$due; old orphan namespaces=$orphans; pending deliveries=$pending; failures=$failures. No personal values printed.");

        return $failures ? self::FAILURE : self::SUCCESS;
    }
}
