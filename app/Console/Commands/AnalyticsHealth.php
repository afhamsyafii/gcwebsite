<?php

namespace App\Console\Commands;

use App\Services\Analytics\Reports;
use App\Services\Analytics\Settings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

final class AnalyticsHealth extends Command
{
    protected $signature = 'analytics:health';

    protected $description = 'Read aggregate first-party analytics readiness and activity';

    public function handle(Reports $reports): int
    {
        $valid = Settings::valid();
        $this->line('Tracking '.(Settings::enabled() ? 'enabled' : 'disabled'));
        $this->line('Collector configuration '.($valid ? 'ready' : 'invalid'));
        $this->line('Consent required · host-only Secure, HttpOnly, SameSite=Lax preference');
        $productionHttps = ! app()->isProduction() || str_starts_with((string) config('app.url'), 'https://');
        $this->line('Consent configuration '.($productionHttps ? 'ready for HTTPS verification' : 'requires a production HTTPS APP_URL'));

        try {
            if (! $reports->ready()) {
                $this->error('Analytics schema incomplete. Apply the reviewed additive migration.');

                return self::FAILURE;
            }
            $this->line('Analytics schema ready');
            $this->line('Anonymous browsers '.DB::table('analytics_visitors')->count());
            $this->line('Sessions '.DB::table('analytics_sessions')->count());
            $this->line('Page views '.DB::table('analytics_page_views')->count());
            $this->line('Latest recorded activity UTC '.(DB::table('analytics_page_views')->max('viewed_at') ?? 'none'));
        } catch (Throwable) {
            $this->error('Analytics schema or aggregate data unavailable.');

            return self::FAILURE;
        }

        return $valid && $productionHttps ? self::SUCCESS : self::FAILURE;
    }
}
