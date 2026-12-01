<?php

namespace App\Console\Commands;

use App\Services\Clients\ClientFiles;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CleanupClientFiles extends Command
{
    protected $signature = 'clients:cleanup-files {--apply} {--reviewed} {--after-id=0} {--limit=100}';

    protected $description = 'Inspect or retire aged unreferenced files in the private Client file journal';

    public function handle(ClientFiles $files): int
    {
        if ($this->option('apply') && ! $this->option('reviewed')) {
            $this->error('Confirm cleanup review with --reviewed.');

            return self::FAILURE;
        }
        $after = filter_var($this->option('after-id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $limit = filter_var($this->option('limit'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 250]]);
        if ($after === false || $limit === false) {
            $this->error('Use a non-negative cursor and a batch limit of 1 to 250.');

            return self::FAILURE;
        }
        $tasks = DB::table('client_file_tasks')->where('created_at', '<', now()->subHour())->where('id', '>', $after)
            ->orderBy('id')->limit($limit)->get(['id', 'path']);
        foreach ($tasks as $task) {
            $after = $task->id;
            $state = $this->option('apply') ? ($files->cleanup($task->path) ? 'retired' : 'retained') : 'pending';
            $this->line('Task #'.$task->id.' '.$state);
        }
        $this->info('Next --after-id='.$after.'. Recent stages are excluded.');

        return self::SUCCESS;
    }
}
