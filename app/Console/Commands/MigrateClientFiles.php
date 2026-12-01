<?php

namespace App\Console\Commands;

use App\Models\Client;
use App\Models\ClientHistoricalFile;
use App\Services\Clients\LegacyFiles;
use Illuminate\Console\Command;

class MigrateClientFiles extends Command
{
    protected $signature = 'clients:migrate-files {--apply} {--reviewed} {--history} {--after-id=0} {--limit=100}';

    protected $description = 'Inventory legacy Client files and optionally copy reviewed batches into private storage';

    public function handle(LegacyFiles $legacy): int
    {
        $apply = $this->option('apply');
        if ($apply && ! $this->option('reviewed')) {
            $this->error('Confirm the approved backup and legacy URL containment with --reviewed before applying.');

            return self::FAILURE;
        }
        $after = filter_var($this->option('after-id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $limit = filter_var($this->option('limit'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 250]]);
        if ($after === false || $limit === false) {
            $this->error('Use a non-negative cursor and a batch limit of 1 to 250.');

            return self::FAILURE;
        }
        $history = $this->option('history');
        $source = $history ? ClientHistoricalFile::class : Client::class;
        $batch = $source::whereNull('file_classification')->where('id', '>', $after)->orderBy('id')->limit($limit)->get();

        // Count references before the first mutation in this batch.
        $paths = $batch->pluck('file_path')->unique();
        $counts = [];
        foreach ([Client::class, ClientHistoricalFile::class] as $model) {
            foreach ($model::whereNull('file_classification')->whereIn('file_path', $paths)
                ->selectRaw('file_path, count(*) as references_count')->groupBy('file_path')->pluck('references_count', 'file_path') as $path => $count) {
                $counts[$path] = ($counts[$path] ?? 0) + $count;
            }
        }
        $failures = 0;
        foreach ($batch as $client) {
            $status = $legacy->move($client, $apply);
            $this->line(($history ? 'Historical file #' : 'Client #').$client->id.' '.$status.' legacy-references='.($counts[$client->file_path] ?? 0));
            $after = $client->id;
            if (! in_array($status, ['ready-private', 'migrated-private', 'already-classified'], true)) {
                $failures++;
            }
        }
        $this->info(($apply ? 'Apply' : 'Dry run').' processed '.$batch->count().'; review '.$failures.'; next --after-id='.$after.'.');
        $this->line('Legacy public bytes retained. Keep server containment and review unresolved IDs.');

        return $failures ? self::FAILURE : self::SUCCESS;
    }
}
