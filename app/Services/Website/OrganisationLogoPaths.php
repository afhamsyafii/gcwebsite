<?php

namespace App\Services\Website;

use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class OrganisationLogoPaths
{
    public static function absolute(string $relative, bool $createFolder = false): string
    {
        $parts = explode('/', $relative);
        if (config('filesystems.disks.public.driver') !== 'local'
            || preg_match('~[\x00-\x1f\x7f\\\\:?#%]|(^|/)\.{1,2}(/|$)~', $relative)
            || in_array('', $parts, true)) {
            throw new RuntimeException('unsafe-path');
        }
        if (self::windows()) {
            foreach ($parts as $part) {
                if (strpbrk($part, '<>"|*') !== false || rtrim($part, ' .') !== $part
                    || preg_match('/^(?:CON|PRN|AUX|NUL|CONIN\$|CONOUT\$|COM[0-9¹²³]|LPT[0-9¹²³]) *(?:\.|$)/iu', $part)) {
                    throw new RuntimeException('unsafe-path');
                }
            }
        }

        clearstatcache(true);
        $root = self::nativeRoot(Storage::disk('public')->path(''));
        [$canonical, $anchor] = self::projectDirectory($root);
        self::assertCanonical($root, $canonical, allowMissing: true);
        foreach (config('filesystems.disks') as $name => $disk) {
            if ($name === 'public' || ($disk['driver'] ?? null) !== 'local' || ! is_string($disk['root'] ?? null)) {
                continue;
            }

            [$other, $otherAnchor, $namedOtherAnchor] = self::projectDirectory(self::nativeRoot($disk['root']));
            if (self::windows()) {
                // Windows realpath can leave chained directory aliases unresolved.
                // Reject ambiguous private roots, including parents of missing paths.
                self::assertCanonical($namedOtherAnchor, $otherAnchor);
            }
            $publicKey = self::key($canonical);
            $privateKey = self::key($other);
            if ($publicKey === $privateKey
                || str_starts_with($publicKey, $privateKey.DIRECTORY_SEPARATOR)
                || str_starts_with($privateKey, $publicKey.DIRECTORY_SEPARATOR)) {
                throw new RuntimeException('unsafe-path');
            }

            if (self::windows() && $publicKey[0] !== $privateKey[0]) {
                $publicDevice = @stat($anchor)['dev'] ?? 0;
                $privateDevice = @stat($otherAnchor)['dev'] ?? 0;
                if (! $publicDevice || ! $privateDevice || $publicDevice === $privateDevice) {
                    throw new RuntimeException('unsafe-path');
                }
            }
        }

        $filename = array_pop($parts);
        $directory = $parts ? self::join($canonical, implode(DIRECTORY_SEPARATOR, $parts)) : $canonical;
        [$resolved] = self::projectDirectory($directory);
        self::assertCanonical($directory, $resolved, allowMissing: true);
        if ($createFolder && ! is_dir($resolved)) {
            if (! @mkdir($resolved, 0755, true) && ! is_dir($resolved)) {
                throw new RuntimeException('storage-unavailable');
            }
            clearstatcache(true);
        }
        if (! is_dir($resolved)) {
            throw new RuntimeException('missing-file');
        }

        $actual = realpath($directory);
        self::assertCanonical($directory, $actual);

        return self::join(self::nativeRoot($actual), $filename);
    }

    public static function assertCanonical(string $path, string|false $resolved, bool $allowMissing = false): void
    {
        if ($resolved === false || self::key($path) !== self::key($resolved) || is_link($path)) {
            throw new RuntimeException('unsafe-path');
        }

        // On Windows a junction can have directory mode. lstat describes the
        // named entry and stat follows it. Check each existing component even
        // when target and original path differ only in case.
        if (self::windows()) {
            for ($part = $path; dirname($part) !== $part; $part = dirname($part)) {
                $named = @lstat($part);
                if ($named === false && $allowMissing && ! file_exists($part)) {
                    continue;
                }
                $target = @stat($part);
                if (! $named || ! $target || ! $named['dev'] || ! $named['ino']
                    || $named['dev'] !== $target['dev'] || $named['ino'] !== $target['ino']) {
                    throw new RuntimeException('unsafe-path');
                }
            }
        }
    }

    private static function projectDirectory(string $path): array
    {
        $parts = [];
        while (($resolved = realpath($path)) === false) {
            $parent = dirname($path);
            if ($parent === $path || is_link($path) || @lstat($path) !== false) {
                throw new RuntimeException('unsafe-path');
            }
            array_unshift($parts, basename($path));
            $path = $parent;
        }

        if (! is_dir($resolved)) {
            throw new RuntimeException('unsafe-path');
        }
        $anchor = self::nativeRoot($resolved);

        return [$parts ? self::join($anchor, implode(DIRECTORY_SEPARATOR, $parts)) : $anchor, $anchor, $path];
    }

    private static function nativeRoot(string $path): string
    {
        if (self::windows()) {
            $path = str_replace('/', DIRECTORY_SEPARATOR, $path);
        }
        $absolute = self::windows() ? ctype_alpha(substr($path, 0, 1)) && substr($path, 1, 2) === ':\\' : str_starts_with($path, '/');
        if (! $absolute || array_intersect(['.', '..'], explode(DIRECTORY_SEPARATOR, $path))) {
            throw new RuntimeException('unsafe-path');
        }

        $trimmed = rtrim($path, DIRECTORY_SEPARATOR);

        return $trimmed === '' || (self::windows() && strlen($trimmed) === 2) ? $trimmed.DIRECTORY_SEPARATOR : $trimmed;
    }

    private static function key(string $path): string
    {
        $path = self::nativeRoot($path);

        return rtrim(self::windows() ? mb_strtolower($path, 'UTF-8') : $path, DIRECTORY_SEPARATOR);
    }

    private static function join(string $directory, string $name): string
    {
        return rtrim($directory, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$name;
    }

    private static function windows(): bool
    {
        return PHP_OS_FAMILY === 'Windows';
    }
}
