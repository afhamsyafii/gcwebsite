<?php

namespace App\Services\Analytics;

use App\Models\Insight;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use JsonException;

final class Collector
{
    private const TOKEN_LIFETIME = 300;

    public function issue(Request $request, string $browser, string $path): string
    {
        $insight = $request->routeIs('insights.show') ? $request->attributes->get(Insight::class) : null;

        return Crypt::encryptString(json_encode([
            'purpose' => 'analytics.page.v1',
            'browser' => hash('sha256', $browser),
            'event_id' => bin2hex(random_bytes(16)),
            'issued' => now()->timestamp,
            'path' => $path,
            'route_name' => $request->route()->getName(),
            'insight_id' => $insight?->getKey(),
            ...Attribution::from($request),
        ], JSON_THROW_ON_ERROR));
    }

    public function accept(mixed $token, string $browser): void
    {
        if (! is_string($token) || strlen($token) > 2048) {
            return;
        }
        try {
            $event = json_decode(Crypt::decryptString($token), true, flags: JSON_THROW_ON_ERROR);
        } catch (DecryptException|JsonException) {
            return;
        }

        $time = now()->timestamp;
        if (($event['purpose'] ?? null) !== 'analytics.page.v1' || ! hash_equals($event['browser'], hash('sha256', $browser))
            || $event['issued'] > $time || $event['issued'] <= $time - self::TOKEN_LIFETIME) {
            return;
        }

        DB::transaction(function () use ($event) {
            $now = now()->toImmutable()->utc();
            // Acquire a write lock for this browser even if two requests encounter its first event together.
            DB::table('analytics_visitors')->upsert([
                'browser_hash' => $event['browser'], 'first_seen_at' => $now, 'last_seen_at' => $now,
            ], ['browser_hash'], ['browser_hash']);
            $visitor = DB::table('analytics_visitors')->where('browser_hash', $event['browser'])->lockForUpdate()->first();

            if (DB::table('analytics_page_views')->where('event_id', $event['event_id'])->exists()) {
                return;
            }

            $now = max($now, CarbonImmutable::parse($visitor->last_seen_at, 'UTC'));
            $session = DB::table('analytics_sessions')->where('visitor_id', $visitor->id)->latest('id')->first();
            if ($session === null || CarbonImmutable::parse($session->last_activity_at, 'UTC')->lte($now->subMinutes(Settings::SESSION_MINUTES))) {
                $sessionId = DB::table('analytics_sessions')->insertGetId([
                    'visitor_id' => $visitor->id,
                    'started_at' => $now,
                    'last_activity_at' => $now,
                    'landing_path' => $event['path'],
                    'traffic_source' => $event['traffic_source'],
                    'referring_domain' => $event['referring_domain'],
                    'device' => $event['device'],
                    'browser_family' => $event['browser_family'],
                ]);
            } else {
                $sessionId = $session->id;
                DB::table('analytics_sessions')->where('id', $sessionId)->update(['last_activity_at' => $now]);
            }

            $insightId = $event['insight_id'] ?? null;
            if ($insightId !== null && ! DB::table('analytics_page_views')->where('session_id', $sessionId)
                ->where('insight_id', $insightId)->exists() && ! Insight::incrementPublishedViewCount($insightId)) {
                // The article became ineligible since rendering. Its original page view remains valid.
                $insightId = null;
            }

            DB::table('analytics_page_views')->insert([
                'session_id' => $sessionId,
                'event_id' => $event['event_id'],
                'path' => $event['path'],
                'route_name' => $event['route_name'],
                'viewed_at' => $now,
                'insight_id' => $insightId,
            ]);
            DB::table('analytics_visitors')->where('id', $visitor->id)->update(['last_seen_at' => $now]);
        }, 3);
    }
}
