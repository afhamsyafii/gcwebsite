<?php

return [
    'enabled' => env('ANALYTICS_ENABLED', false),
    'session_timeout' => env('ANALYTICS_SESSION_TIMEOUT', 30),
    'retention_days' => env('ANALYTICS_RETENTION_DAYS', 90),
    'auto_prune' => env('ANALYTICS_AUTO_PRUNE', false),
    'timezone' => env('ANALYTICS_TIMEZONE', 'Asia/Kuala_Lumpur'),
    'campaigns' => env('ANALYTICS_CAMPAIGNS', ''),
    'referring_domains' => env('ANALYTICS_REFERRING_DOMAINS', ''),
];
