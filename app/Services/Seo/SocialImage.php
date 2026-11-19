<?php

namespace App\Services\Seo;

class SocialImage
{
    public function resolve(array $candidates, string $domain, array $routedFiles = []): ?array
    {
        foreach ($candidates as $candidate) {
            if (! is_string($candidate) || trim($candidate) === '') {
                continue;
            }
            $url = str_starts_with($candidate, '/') && ! str_starts_with($candidate, '//')
                ? $domain.$candidate : $candidate;
            $parts = parse_url($url);
            if (! $parts || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])
                || isset($parts['user']) || isset($parts['pass'])
                || isset($parts['fragment']) || str_contains($url, '\\') || ! filter_var($url, FILTER_VALIDATE_URL)) {
                continue;
            }
            $extension = strtolower(pathinfo($parts['path'] ?? '', PATHINFO_EXTENSION));
            if ($extension !== '' && ! in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif'], true)) {
                continue;
            }
            $image = ['url' => $url, 'width' => null, 'height' => null];
            if ($parts['host'] === parse_url($domain, PHP_URL_HOST)) {
                $path = rawurldecode($parts['path'] ?? '');
                if (str_contains($path, "\0") || str_contains($path, '\\') || preg_match('~(?:^|/)\.\.(?:/|$)~', $path)) {
                    continue;
                }
                $root = realpath(str_starts_with($path, '/storage/') ? storage_path('app/public') : public_path());
                $file = realpath(public_path(ltrim($path, '/')));
                if (isset($routedFiles[$url])) {
                    $file = realpath($routedFiles[$url]['file']);
                    $root = realpath($routedFiles[$url]['root']);
                }
                if (! $file || ! $root || ! str_starts_with($file, $root.DIRECTORY_SEPARATOR) || ! is_file($file)) {
                    continue;
                }
                $dimensions = @getimagesize($file);
                if (! $dimensions || ! in_array($dimensions['mime'] ?? '', ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/avif'], true)) {
                    continue;
                }
                $image['width'] = $dimensions[0];
                $image['height'] = $dimensions[1];
            }

            return $image;
        }

        return null;
    }
}
