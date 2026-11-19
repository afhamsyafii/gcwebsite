<?php

namespace App\Console\Commands;

use App\Models\FormDelivery;
use App\Security\Rbac;
use App\Services\Forms\SubmissionAdministration;
use Illuminate\Console\Command;

class ResolveFormDelivery extends Command
{
    protected $signature = 'forms:delivery-resolve {id} {--outcome= : sent or retry after provider investigation} {--reviewed}';

    protected $description = 'Resolve a stale/uncertain Forms delivery after an operator reviews the provider outcome';

    public function handle(): int
    {
        if (! $this->option('reviewed') || ! in_array($this->option('outcome'), ['sent', 'retry'], true)) {
            $this->error('Review provider evidence and specify --reviewed --outcome=sent or retry. Retry can duplicate an already delivered message.');

            return self::FAILURE;
        }
        Rbac::mutate(function () {
            $initial = FormDelivery::findOrFail($this->argument('id'));
            $s = app(SubmissionAdministration::class)->lock($initial->form_submission_id);
            abort_if($s->anonymized_at || $s->anonymization_pending_at, 409);
            $d = FormDelivery::whereKey($initial->id)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($d->status, ['sending', 'uncertain'], true), 409);
            $d->status = $this->option('outcome') === 'sent' ? 'sent' : 'pending';
            $d->save();
            Rbac::audit('forms.delivery.resolved', 'delivery:'.$d->id, ['outcome' => $this->option('outcome')]);
        });
        $this->info('Delivery disposition recorded. Pending messages can be dispatched by forms:maintenance --apply.');

        return self::SUCCESS;
    }
}
