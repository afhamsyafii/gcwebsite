<?php

namespace App\Console\Commands;

use App\Services\Analytics\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Throwable;

final class PruneAnalytics extends Command
{
    protected $signature = 'analytics:prune {--apply : Delete eligible analytics rows after a reviewed dry run}';

    protected $description = 'Preview or apply bounded analytics retention without touching historical visitors';

    public function handle(): int
    {
        $retention = Settings::retentionDays();
        if ($retention === false) {
            $this->error('Set ANALYTICS_RETENTION_DAYS to a whole number from 7 through 365.');

            return self::FAILURE;
        }

        $cutoff = now()->toImmutable()->utc()->subDays($retention);
        $apply = (bool) $this->option('apply');
        $views = DB::table('analytics_page_views')->where('viewed_at', '<', $cutoff);
        // Preview the completed cleanup. Apply checks the rows actually remaining after each bounded pass.
        $hasViews = fn (Builder $query) => $this->sessionViews($query, $apply ? null : $cutoff);
        $sessions = DB::table('analytics_sessions')->where('last_activity_at', '<', $cutoff)
            ->whereNotExists($hasViews);
        $visitors = DB::table('analytics_visitors')->where('last_seen_at', '<', $cutoff)
            ->whereNotExists(fn (Builder $query) => $query->selectRaw('1')->from('analytics_sessions')
                ->whereColumn('analytics_sessions.visitor_id', 'analytics_visitors.id')
                ->when(! $apply, fn (Builder $query) => $query->where(fn (Builder $retained) => $retained
                    ->where('last_activity_at', '>=', $cutoff)->orWhereExists($hasViews))));

        $this->line(($apply ? 'Apply' : 'Dry run').' · older than '.$cutoff->toDateTimeString().' UTC');
        try {
            foreach (['page views' => $views, 'orphan sessions' => $sessions, 'orphan browsers' => $visitors] as $name => $query) {
                $count = $apply ? $this->remove($query) : $query->count();
                $this->line($name.' '.$count);
            }
        } catch (Throwable) {
            $this->error('Retention was interrupted. Check schema and database health, then repeat the preview.');

            return self::FAILURE;
        }

        $this->line($apply ? 'Each table is limited to 10,000 removals per run.' : 'No records deleted. Counts project a complete cleanup at this cutoff.');

        return self::SUCCESS;
    }

    private function sessionViews(Builder $query, ?CarbonImmutable $cutoff): void
    {
        $query->selectRaw('1')->from('analytics_page_views')->whereColumn('analytics_page_views.session_id', 'analytics_sessions.id')
            ->when($cutoff !== null, fn (Builder $query) => $query->where('viewed_at', '>=', $cutoff));
    }

    private function remove(Builder $query): int
    {
        $count = 0;
        for ($batch = 0; $batch < 20; $batch++) {
            $ids = (clone $query)->orderBy('id')->limit(500)->pluck('id');
            if ($ids->isEmpty()) {
                break;
            }
            $count += (clone $query)->whereIntegerInRaw('id', $ids)->delete();
        }

        return $count;
    }
}
