<?php

namespace App\Console\Commands;

use App\Models\Institution;
use App\Models\Partner;
use App\Services\Website\OrganisationLogoFiles;
use Illuminate\Console\Command;

final class InventoryInstitutionLogos extends Command
{
    protected $signature = 'institutions:inventory-logos {--after-id=0} {--limit=100} {--file= : Inspect one relative path in a legacy Institution directory}';

    protected $description = 'Inventory Institution logo references and historical files without moving or changing them';

    public function handle(OrganisationLogoFiles $logos): int
    {
        if (is_string($file = $this->option('file'))) {
            if (! in_array(dirname($file), OrganisationLogoFiles::LEGACY_INSTITUTION_FOLDERS, true)) {
                $this->error('Use a relative file name in a legacy Institution directory.');

                return self::FAILURE;
            }
            $this->reportResult($logos, 'File', $file);

            return self::SUCCESS;
        }

        $after = filter_var($this->option('after-id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $limit = filter_var($this->option('limit'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 250]]);
        if ($after === false || $limit === false) {
            $this->error('Use a non-negative cursor and a limit from 1 to 250.');

            return self::FAILURE;
        }
        $rows = Institution::where('id', '>', $after)->orderBy('id')->limit($limit)->get(['id', 'file_path']);
        foreach ($rows as $row) {
            $this->reportResult($logos, 'Institution #'.$row->id, $row->file_path);
        }
        $this->info("Read-only inventory processed {$rows->count()} rows. Next --after-id=".($rows->last()?->id ?? $after).'.');

        return self::SUCCESS;
    }

    private function reportResult(OrganisationLogoFiles $logos, string $label, string $path): void
    {
        $info = $path === '' ? ['status' => 'no-file-reference'] : $logos->inspect($path);
        $references = $path === '' ? 0 : Institution::where('file_path', $path)->count() + Partner::where('file_path', $path)->count();
        $mime = $info['detected'] ?? '-';
        $hash = $info['sha256'] ?? '-';
        $this->line("$label {$info['status']} references=$references mime=$mime sha256=$hash");
    }
}
