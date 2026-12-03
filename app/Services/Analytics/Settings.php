<?php

namespace App\Services\Analytics;

use DateTimeZone;

final class Settings
{
    public const SESSION_MINUTES = 30;

    public static function enabled(): bool
    {
        return config('analytics.enabled') === true && self::valid();
    }

    public static function valid(): bool
    {
        return is_bool(config('analytics.enabled')) && is_bool(config('analytics.auto_prune'))
            && filter_var(config('analytics.session_timeout'), FILTER_VALIDATE_INT) === self::SESSION_MINUTES
            && self::retentionDays() !== false
            && in_array(config('analytics.timezone'), DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true);
    }

    public static function retentionDays(): int|false
    {
        return filter_var(config('analytics.retention_days'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 7, 'max_range' => 365],
        ]);
    }

    public static function timezone(): string
    {
        $zone = config('analytics.timezone');

        return in_array($zone, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true) ? $zone : 'Asia/Kuala_Lumpur';
    }
}
