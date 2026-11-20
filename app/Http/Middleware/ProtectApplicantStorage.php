<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use League\Flysystem\WhitespacePathNormalizer;

class ProtectApplicantStorage
{
    public function handle(Request $r, Closure $next)
    {
        // Laravel's optional signed local-disk server is outside the web/auth
        // stack. Applicant namespaces must always use the explicit CMS route.
        $url = config('filesystems.disks.local.url');
        $prefix = is_string($url) ? rtrim(parse_url($url, PHP_URL_PATH) ?? '/storage', '/') : '/storage';
        $path = '/'.$r->decodedPath();
        if (str_starts_with($path, $prefix.'/')) {
            try {
                $relative = (new WhitespacePathNormalizer)->normalizePath(substr($path, strlen($prefix) + 1));
            } catch (\Throwable) {
                abort(404);
            }
            if (in_array(explode('/', $relative)[0], ['resumes', 'additional_docs'], true)) {
                abort(404);
            }
        }

        return $next($r);
    }
}
