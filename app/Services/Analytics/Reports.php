<?php

namespace App\Services\Analytics;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

final class Reports
{
    public const TABLES = ['analytics_visitors', 'analytics_sessions', 'analytics_page_views'];

    public function dashboard(string $period): array
    {
        $today = now()->toImmutable()->setTimezone(Settings::timezone())->startOfDay();
        $end = $today->addDay();
        $start = match ($period) {
            'today' => $today,
            'month' => $today->startOfMonth(),
            'year' => $today->startOfYear(),
            '30d' => $today->subDays(29),
            default => $today->subDays(6),
        };
        $ranges = [];
        for ($day = $start; $day < $end; $day = $until) {
            $until = $period === 'year' ? $day->addMonth() : $day->addDay();
            $label = $day->format($period === 'year' ? 'M Y' : 'j M');
            $ranges[$label] = [$day, min($until, $end)];
        }

        $counts = ['today' => 0, 'month' => 0, 'year' => 0, 'total' => 0];
        $buckets = array_fill_keys(array_keys($ranges), 0);
        $available = true;
        try {
            $counts = [
                ...$this->countRanges(['today' => [$today, $end], 'month' => [$today->startOfMonth(), $end], 'year' => [$today->startOfYear(), $end]]),
                'total' => DB::table('analytics_page_views')->count(),
            ];
            $buckets = $this->countRanges($ranges);
        } catch (Throwable) {
            $available = false;
        }

        return [
            ...$counts, 'labels' => array_keys($buckets), 'values' => array_values($buckets),
            'available' => $available, 'enabled' => Settings::enabled(), 'timezone' => Settings::timezone(),
        ];
    }

    public function ready(): bool
    {
        foreach (self::TABLES as $table) {
            if (! Schema::hasTable($table)) {
                return false;
            }
        }

        return Schema::hasColumn('analytics_page_views', 'insight_id');
    }

    private function countRanges(array $ranges): array
    {
        // Each scalar count uses the UTC time index. One round trip returns a bounded
        // set of buckets without evaluating every bucket for every matching row.
        $query = DB::query();
        $aliases = [];
        foreach ($ranges as $label => [$from, $until]) {
            $alias = 'bucket_'.count($aliases);
            $count = DB::table('analytics_page_views')->where('viewed_at', '>=', $from->utc())
                ->where('viewed_at', '<', $until->utc())->selectRaw('COUNT(*)');
            $query->selectSub($count, $alias);
            $aliases[$label] = $alias;
        }
        $result = $query->first();

        return array_map(fn (string $alias) => (int) $result->{$alias}, $aliases);
    }
}
