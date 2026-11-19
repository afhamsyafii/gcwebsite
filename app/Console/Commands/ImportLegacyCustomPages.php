<?php

namespace App\Console\Commands;

use App\Models\Page;
use App\Security\Rbac;
use App\Services\CmsPublishing;
use App\Services\CustomPageAssets;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Throwable;
use ZipArchive;

class ImportLegacyCustomPages extends Command
{
    protected $signature = 'custom-pages:import-legacy {--apply} {--reviewed : Confirm a maintenance window and reviewed legacy file inventory}';

    protected $description = 'Preview/copy validated legacy public page files into private versions; never deletes originals';

    public function handle(CustomPageAssets $assets): int
    {
        if ($this->option('apply') && ! $this->option('reviewed')) {
            $this->error('Use a reviewed maintenance window and --reviewed before applying.');

            return self::FAILURE;
        }
        foreach (Page::withTrashed()->whereIn('page_type', ['html', 'static'])->cursor() as $page) {
            if ($assets->privatePath($page->file_path)) {
                continue;
            }
            $this->line('Legacy files require review for page '.$page->id);
            if (! $this->option('apply')) {
                continue;
            }
            $temporary = tempnam(sys_get_temp_dir(), 'gc-page-import-');
            $prepared = null;
            try {
                $index = $assets->file($page, 'index.html');
                $root = dirname($index);
                $version = CmsPublishing::version($page);
                $zip = new ZipArchive;
                if ($zip->open($temporary, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                    throw new RuntimeException('Cannot prepare legacy copy.');
                }
                try {
                    $count = 0;
                    $total = 0;
                    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST) as $entry) {
                        if ($entry->isLink()) {
                            throw new RuntimeException('Legacy links require manual review.');
                        }
                        if ($entry->isDir()) {
                            continue;
                        }
                        $name = substr($entry->getPathname(), strlen($root) + 1);
                        if (++$count > config('custom-pages.max_entries') || ! $assets->pathAllowed($name) || $entry->getSize() > config('custom-pages.max_file_bytes') || ($total += $entry->getSize()) > config('custom-pages.max_expanded_bytes')) {
                            throw new RuntimeException('Legacy file limits or path require review.');
                        }
                        if (! $zip->addFile($entry->getPathname(), $name)) {
                            throw new RuntimeException('Could not prepare legacy file.');
                        }
                    }
                } finally {
                    $zip->close();
                }
                $prepared = $assets->stage(new UploadedFile($temporary, 'legacy.zip', 'application/zip', null, true), 'static');
                Rbac::mutate(function () use ($page, $version, $prepared) {
                    $current = Page::withTrashed()->whereKey($page->id)->lockForUpdate()->firstOrFail();
                    if (! hash_equals(CmsPublishing::version($current), $version)) {
                        throw new RuntimeException('Page changed during legacy import; original reference retained.');
                    }
                    $current->forceFill(['file_path' => $prepared])->save();
                    DB::table('custom_page_file_tasks')->where('path', $prepared)->delete();
                    Rbac::audit('page.files-imported-cli', 'page:'.$current->id, []);
                });
                $this->info('Verified private copy committed; public originals still require controlled removal.');
            } catch (Throwable) {
                $assets->cleanup($prepared);
                $this->error('Import stopped without deleting public originals. Inspect page '.$page->id.' and retry under maintenance.');

                return self::FAILURE;
            } finally {
                if (is_file($temporary)) {
                    unlink($temporary);
                }
            }
        }

        return self::SUCCESS;
    }
}
