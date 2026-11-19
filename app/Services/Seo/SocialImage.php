<?php

namespace App\Services\Seo;

use App\Models\KnowledgeAsset;
use App\Services\Knowledge\Media;

class SocialImage
{
    public function resolve(array $candidates, string $domain, array $unused = []): ?array
    {
        foreach ($candidates as $candidate) {
            if (! is_string($candidate) || $candidate === '') {
                continue;
            }
            $url = str_starts_with($candidate, '/') && ! str_starts_with($candidate, '//') ? $domain.$candidate : $candidate;
            $parts = parse_url($url);
            if (! $parts || ($parts['scheme'] ?? '') !== 'https' || ($parts['host'] ?? '') !== 'goldcheers.com.my'
                || array_intersect(['user', 'pass', 'port', 'query', 'fragment'], array_keys($parts)) || preg_match('/[\x00-\x20\\\\]/', $url)) {
                continue;
            }
            $path = rawurldecode($parts['path'] ?? '');
            if (preg_match('/[\x00-\x1f\\\\]/', $path) || preg_match('~(?:^|/)\.\.(?:/|$)~', $path)) {
                continue;
            }
            if (preg_match('~^/knowledge-center/media/([1-9][0-9]*)$~D', $path, $m)) {
                $descriptor = app(Media::class)->imageDescriptor(KnowledgeAsset::find($m[1]));
                if (! $descriptor) {
                    continue;
                }
                $dimensions = @getimagesize($descriptor['file']);
                if ($dimensions && in_array($dimensions['mime'] ?? '', ['image/jpeg', 'image/png', 'image/webp'], true)) {
                    return ['url' => $url, 'width' => $dimensions[0], 'height' => $dimensions[1]];
                }

                continue;
            }
            $publicMedia = str_starts_with($path, '/storage/');
            if (! $publicMedia && ! str_starts_with($path, '/img/')) {
                continue;
            }
            $root = realpath($publicMedia ? storage_path('app/public') : public_path('img'));
            $file = realpath($publicMedia ? storage_path('app/public/').substr($path, 9) : public_path(ltrim($path, '/')));
            if (! $root || ! $file || ! str_starts_with($file, $root.DIRECTORY_SEPARATOR) || ! is_file($file) || filesize($file) > 10 * 1024 * 1024) {
                continue;
            }
            if (! in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif'], true)) {
                continue;
            }
            $dimensions = @getimagesize($file);
            if (! $dimensions || ! in_array($dimensions['mime'] ?? '', ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/avif'], true)) {
                continue;
            }

            return ['url' => $url, 'width' => $dimensions[0], 'height' => $dimensions[1]];
        }

        return null;
    }
}
