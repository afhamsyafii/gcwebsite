<?php

namespace App\Console\Commands;

use App\Models\KnowledgeAsset;
use App\Services\Knowledge\Media;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CleanupKnowledgeMedia extends Command
{
    protected $signature = 'knowledge:cleanup-media {--apply : Remove only unreferenced files older than 24 hours}';

    protected $description = 'Preview interrupted Knowledge media preparations; retain every database-referenced file';

    public function handle(Media $media): int
    {
        $paths = DB::table('knowledge_asset_stages')->where('created_at', '<', now()->subDay())->pluck('path');
        // Also find preparations orphaned before their journal could be recovered.
        foreach (Storage::disk('knowledge_uploads')->files('files') as $path) {
            try {
                $file = $media->path($path);
                if (is_file($file) && filemtime($file) < now()->subDay()->timestamp) {
                    $paths->push($path);
                }
            } catch (\Throwable) {
                $this->warn('Unrecognized media entry retained.');
            }
        }
        $failed = false;
        foreach ($paths->unique() as $path) {
            if (KnowledgeAsset::where('path', $path)->exists()) {
                continue;
            }
            $this->line(($this->option('apply') ? 'Remove: ' : 'Would remove: ').$path);
            if ($this->option('apply') && ! $media->cleanup($path)) {
                $failed = true;
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
