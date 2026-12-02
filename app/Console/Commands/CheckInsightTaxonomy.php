<?php

namespace App\Console\Commands;

use App\Services\InsightTaxonomyPreflight;
use Illuminate\Console\Command;

final class CheckInsightTaxonomy extends Command
{
    protected $signature = 'insights:taxonomy-preflight';

    protected $description = 'Check taxonomy name collisions and orphaned relationships without changing data';

    public function handle(InsightTaxonomyPreflight $preflight): int
    {
        $issues = $preflight->issues();
        foreach ($issues as $issue) {
            $this->line($issue);
        }
        if ($issues) {
            $this->error('Review the reported IDs and repeat this check after approved reconciliation. Output is limited to 25 results per check.');

            return self::FAILURE;
        }

        $this->info('No taxonomy name collisions or orphaned relationships found. Existing database collation applies.');

        return self::SUCCESS;
    }
}
