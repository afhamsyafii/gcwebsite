<?php

namespace App\Services\Insights;

use App\Models\Insight;
use App\Services\Seo\MetadataText;
use App\Services\Seo\SeoManager;
use App\Services\Seo\SocialImage;
use Illuminate\Support\Str;

class Presentation
{
    public function image(Insight $insight): ?array
    {
        $path = $insight->featured_image;
        // Current CMS writes insights/{generated filename}. Also accept the two
        // historical corporate URL forms without fetching any remote resource.
        if (! is_string($path) || $path === '') {
            return null;
        }
        if (str_starts_with($path, SeoManager::ORIGIN.'/storage/')) {
            $path = substr($path, strlen(SeoManager::ORIGIN.'/storage/'));
        } elseif (str_starts_with($path, '/storage/')) {
            $path = substr($path, 9);
        }
        if (! preg_match('~^insights/[a-zA-Z0-9_-][a-zA-Z0-9._-]*\.(?:jpe?g|png|gif|webp|avif)$~iD', $path)) {
            return null;
        }
        $root = realpath(storage_path('app/public'));
        $walk = storage_path('app/public');
        foreach (explode('/', $path) as $part) {
            $walk .= DIRECTORY_SEPARATOR.$part;
            if (is_link($walk)) {
                return null;
            }
        }
        if (! $root || ! is_file($walk) || ! str_starts_with(realpath($walk), $root.DIRECTORY_SEPARATOR)) {
            return null;
        }

        return app(SocialImage::class)->resolve(['/storage/'.$path], SeoManager::ORIGIN);
    }

    public function summary(Insight $insight, int $length = 155): array
    {
        $text = MetadataText::plain($insight->getRawOriginal('content'));
        $words = preg_match_all('/[\p{Han}\p{Hiragana}\p{Katakana}]|[\p{L}\p{N}]+/u', $text) ?: 0;

        // Reading time is an estimate based on 220 words per minute.
        return [
            'excerpt' => Str::limit($text, $length, '…'),
            'words' => $words,
            'minutes' => $words > 0 ? (int) ceil($words / 220) : null,
        ];
    }

    public function excerpt(Insight $insight, int $length = 220): string
    {
        return MetadataText::plain($insight->getRawOriginal('content'), $length);
    }
}
