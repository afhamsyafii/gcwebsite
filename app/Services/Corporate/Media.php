<?php

namespace App\Services\Corporate;

final class Media
{
    public const WEBM = 'img/about/corporate-film.webm';

    public const VIDEO = 'img/URUSAN LEBIH MUDAH DENGAN PERISIAN SYSTEM DARI GOLD CHEERS SDN BHD.mp4';

    public static function captions(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $source = trim(str_replace(["\r\n", "\r"], "\n", $value));
        if (str_starts_with($source, "WEBVTT\n\n")) {
            $source = substr($source, 8);
        }

        $blocks = preg_split('/\n[\t ]*\n+/', $source);
        $cues = [];
        $previous = '';
        $stamp = '[0-9]{2}:[0-5][0-9]:[0-5][0-9]\.[0-9]{3}';
        foreach ($blocks as $block) {
            if (! preg_match('/^('.$stamp.') --> ('.$stamp.')\n(.+)$/sD', $block, $parts)
                || $parts[1] < $previous || $parts[2] <= $parts[1] || trim($parts[3]) === '') {
                return null;
            }

            $previous = $parts[1];
            $cues[] = $parts[1].' --> '.$parts[2]."\n".htmlspecialchars($parts[3], ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }

        return "WEBVTT\n\n".implode("\n\n", $cues)."\n";
    }

    public static function verifiedDate(string $value): bool
    {
        if (! preg_match('/^(\d{4})(?:-(\d{2})(?:-(\d{2}))?)?$/D', $value, $parts) || (int) $parts[1] < 1000) {
            return false;
        }

        return checkdate((int) ($parts[2] ?? 1), (int) ($parts[3] ?? 1), (int) $parts[1]);
    }

    public static function dateLabel(string $value): string
    {
        return match (strlen($value)) {
            7 => (new \DateTimeImmutable($value.'-01'))->format('F Y'),
            10 => (new \DateTimeImmutable($value))->format('j F Y'),
            default => $value,
        };
    }
}
