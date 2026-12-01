<?php

return [
    // Local, development and staging never inherit live database credentials.
    'non_production' => [
        'site_key' => env('RECAPTCHA_NONPROD_SITE_KEY'),
        'secret_key' => env('RECAPTCHA_NONPROD_SECRET_KEY'),
        'hostnames' => array_values(array_filter(array_map('trim', explode(',', (string) env('RECAPTCHA_NONPROD_HOSTNAMES', ''))))),
    ],
];
