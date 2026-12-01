<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use League\Flysystem\WhitespacePathNormalizer;

final class ProtectLegacyClientFiles
{
    public function handle(Request $request, Closure $next)
    {
        $url = config('filesystems.disks.public.url');
        $configuredPrefix = is_string($url) ? rtrim(parse_url($url, PHP_URL_PATH) ?? '/storage', '/') : '/storage';
        $path = '/'.$request->decodedPath();
        foreach (array_unique(['/storage', $configuredPrefix]) as $prefix) {
            if (! str_starts_with(strtolower($path), strtolower($prefix).'/')) {
                continue;
            }
            try {
                $relative = (new WhitespacePathNormalizer)->normalizePath(substr($path, strlen($prefix) + 1));
            } catch (\Throwable) {
                abort(404);
            }
            abort_if(strtolower(explode('/', $relative)[0]) === 'clients_files', 404);
        }

        return $next($request);
    }
}
