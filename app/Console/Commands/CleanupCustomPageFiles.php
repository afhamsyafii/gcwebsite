<?php

namespace App\Console\Commands;

use App\Models\Page;
use App\Services\CustomPageAssets;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CleanupCustomPageFiles extends Command
{
    protected $signature = 'custom-pages:cleanup {--apply : Remove only unreferenced private versions older than 24 hours}';

    protected $description = 'Preview/retry custom page orphan cleanup; retained soft-deleted pages are protected';

    public function handle(CustomPageAssets $assets): int
    {
        $disk = Storage::disk('local');
        $paths = DB::table('custom_page_file_tasks')->where('created_at', '<', now()->subDay())->pluck('path')->all();
        // Also recover a process interrupted before its journal transaction committed.
        foreach ($disk->directories('custom-pages') as $path) {
            if ($assets->privatePath($path) && ! is_link($disk->path($path)) && filemtime($disk->path($path)) < now()->subDay()->timestamp) {
                $paths[] = $path;
            }
        }
        $failed = false;
        foreach (array_unique($paths) as $path) {
            if (! $assets->privatePath($path) || Page::withTrashed()->where('file_path', $path)->exists()) {
                continue;
            }
            $this->line('Unreferenced private page version: '.basename($path));
            if ($this->option('apply') && ! $assets->cleanup($path)) {
                $failed = true;
                $this->error('Cleanup retained for retry.');
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
