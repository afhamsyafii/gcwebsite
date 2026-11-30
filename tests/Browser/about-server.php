<?php

use App\Services\Corporate\Media;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;

$root = dirname(__DIR__, 2);
require $root.'/vendor/autoload.php';

$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '');
$type = match ($path) {
    '/'.Media::WEBM => 'video/webm',
    '/'.Media::VIDEO => 'video/mp4',
    default => null,
};

// The PHP development server ignores byte ranges. Match static media hosting for WebKit.
if ($type && is_file($file = $root.'/public'.$path)) {
    (new BinaryFileResponse($file, headers: ['Content-Type' => $type]))
        ->prepare(Request::createFromGlobals())
        ->send();

    return true;
}

return require $root.'/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php';
