<?php

namespace App\Http\Middleware;

use App\Services\Website\OrganisationLogoFiles;
use Closure;
use Illuminate\Http\Request;
use League\Flysystem\WhitespacePathNormalizer;

final class ServeLegacyInstitutionLogos
{
    public function __construct(private OrganisationLogoFiles $logos) {}

    public function handle(Request $request, Closure $next)
    {
        $url = config('filesystems.disks.public.url');
        $configuredPrefix = is_string($url) ? rtrim(parse_url($url, PHP_URL_PATH) ?? '/storage', '/') : '/storage';
        $path = '/'.$request->decodedPath();

        foreach (array_unique(['/storage', $configuredPrefix]) as $prefix) {
            if (! str_starts_with(strtolower($path), strtolower($prefix).'/')) {
                continue;
            }
            $relative = substr($path, strlen($prefix) + 1);
            try {
                $normal = (new WhitespacePathNormalizer)->normalizePath($relative);
            } catch (\Throwable) {
                abort(404);
            }
            if (! in_array(strtolower(explode('/', $normal)[0]), OrganisationLogoFiles::LEGACY_INSTITUTION_FOLDERS, true)) {
                continue;
            }

            abort_unless(in_array($request->method(), ['GET', 'HEAD'], true) && $normal === $relative
                && preg_match('~^(?:institutions_files|institution_images)/[^/]+\.(?i:jpe?g|png|gif)$~D', $relative), 404);
            $logo = $this->logos->inspect($relative, includeBytes: true);
            abort_unless($logo['status'] === 'verified-logo', 404);

            return response($request->isMethod('HEAD') ? '' : $logo['bytes'], 200, [
                'Content-Type' => $logo['type'],
                'Content-Length' => strlen($logo['bytes']),
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
                'Content-Security-Policy' => "sandbox; default-src 'none'",
            ]);
        }

        return $next($request);
    }
}
