<?php

namespace Tests\Support;

use Illuminate\Support\Facades\DB;

final class AnalyticsFixture
{
    public static function views(iterable $timestamps): void
    {
        $now = now()->utc();
        $visitor = DB::table('analytics_visitors')->insertGetId([
            'browser_hash' => hash('sha256', random_bytes(32)),
            'first_seen_at' => $now, 'last_seen_at' => $now,
        ]);
        $session = DB::table('analytics_sessions')->insertGetId([
            'visitor_id' => $visitor, 'started_at' => $now, 'last_activity_at' => $now,
            'landing_path' => '/', 'traffic_source' => 'direct', 'device' => 'desktop', 'browser_family' => 'chrome',
        ]);
        foreach ($timestamps as $date) {
            DB::table('analytics_page_views')->insert([
                'session_id' => $session, 'event_id' => bin2hex(random_bytes(16)),
                'path' => '/', 'route_name' => 'home', 'viewed_at' => $date,
            ]);
        }
    }
}
