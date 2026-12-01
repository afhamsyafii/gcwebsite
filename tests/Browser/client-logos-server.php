<?php

$storage = getenv('LARAVEL_STORAGE_PATH');
if (getenv('APP_ENV') !== 'testing' || ! preg_match('~^/tmp/gc-phase2b-browser-client-[A-Za-z0-9]+/storage$~D', (string) $storage)) {
    throw new RuntimeException('Isolated Client browser storage required.');
}

// Pass the same storage root to the web request and the fixture CLI.
$_SERVER['LARAVEL_STORAGE_PATH'] = $storage;

return require dirname(__DIR__, 2).'/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php';
