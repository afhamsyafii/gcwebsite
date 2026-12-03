<?php

namespace App\Console\Commands;

use App\Services\Queues\WorkerDeployment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Throwable;

final class RunQueueWorker extends Command
{
    protected $signature = 'queues:work {lane : default or password-recovery} {--mode=supervisor : Expected deployment profile}';

    protected $description = 'Run one supervised or scheduled database queue lane under a process-owned lock';

    public function handle(): int
    {
        $lane = $this->argument('lane');
        $mode = $this->option('mode');
        $errors = WorkerDeployment::configurationErrors();
        if ($errors !== []) {
            foreach ($errors as $error) {
                $this->error($error);
            }

            return self::INVALID;
        }

        if (! in_array($lane, WorkerDeployment::lanes(), true) || $mode !== WorkerDeployment::mode()) {
            $this->error('Choose a supported queue lane and match --mode to QUEUE_WORKER_MODE.');

            return self::INVALID;
        }

        if (! WorkerDeployment::supportsWorkers() || posix_geteuid() === 0) {
            $this->error('Run managed workers as a non-root Linux CLI user with PCNTL, POSIX and flock.');

            return self::INVALID;
        }

        $directory = WorkerDeployment::lockDirectory();
        if ($directory === null) {
            $this->error('Provision an existing writable private QUEUE_WORKER_LOCK_DIRECTORY.');

            return self::INVALID;
        }

        $path = $directory.DIRECTORY_SEPARATOR.'gc-queue-'.$lane.'.lock';
        $lock = ! is_link($path) && (! file_exists($path) || is_file($path)) ? @fopen($path, 'c+e') : false;
        if ($lock === false) {
            $this->error('Unable to open the persistent worker lock file. Check private storage ownership.');

            return self::FAILURE;
        }

        try {
            if (! @flock($lock, LOCK_EX | LOCK_NB, $busy)) {
                if ($busy && $mode === WorkerDeployment::SCHEDULER) {
                    return self::SUCCESS;
                }

                $this->error('Unable to acquire the worker lock. Check for an existing process and local lock support.');

                return self::FAILURE;
            }

            // Keep the descriptor in the same PHP process as Laravel's daemon and its timeout handler.
            return Artisan::call('queue:work', WorkerDeployment::arguments($lane, $mode), $this->output);
        } catch (Throwable) {
            $this->error('The database worker could not start or continue. Check private deployment diagnostics.');

            return self::FAILURE;
        } finally {
            fclose($lock);
        }
    }
}
