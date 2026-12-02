<?php

namespace App\Services\Website;

use App\Services\Branding\Images;
use App\Support\PublicImages;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;

final class OrganisationLogoFiles
{
    public const MAX_KB = 2048;

    public const INSTITUTION_FOLDER = 'institution_logos';

    public const PARTNER_FOLDER = 'partner_images';

    public const MANAGED_FOLDERS = [self::INSTITUTION_FOLDER, self::PARTNER_FOLDER];

    public const LEGACY_INSTITUTION_FOLDERS = ['institutions_files', 'institution_images'];

    private const LEGACY_KB = 4096;

    public function __construct(private Images $images) {}

    public static function url(?string $path): ?string
    {
        return PublicImages::path($path) && app(self::class)->inspect($path)['status'] === 'verified-logo'
            ? PublicImages::availableUrl($path) : null;
    }

    public function prepare(UploadedFile $file, string $folder, string $field): string
    {
        if (! in_array($folder, self::MANAGED_FOLDERS, true)) {
            throw new ProcessingFailure('Invalid organisation logo folder.');
        }

        $extension = strtolower($file->getClientOriginalExtension());
        if (! isset(Images::LOGO_TYPES[$extension]) || ! $file->isValid() || $file->getSize() > self::MAX_KB * 1024) {
            throw ValidationException::withMessages([$field => 'Upload a supported logo up to 2 MB.']);
        }
        $bytes = @file_get_contents($file->getRealPath(), false, null, 0, self::MAX_KB * 1024 + 1);
        if (! is_string($bytes)) {
            throw new ProcessingFailure('The logo could not be read.');
        }
        if (strlen($bytes) !== $file->getSize()) {
            throw ValidationException::withMessages([$field => 'The uploaded logo bytes are incomplete.']);
        }
        try {
            $this->images->validateLogoBytes($bytes, $extension, self::MAX_KB);
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages([$field => 'Upload a complete JPG, JPEG, PNG or GIF within the permitted dimensions.']);
        }

        $relative = $folder.'/'.Str::uuid().'.'.$extension;
        try {
            $absolute = $this->absolute($relative, createFolder: true);
        } catch (RuntimeException $error) {
            throw new ProcessingFailure('The logo destination is unavailable.', previous: $error);
        }
        $stream = @fopen($absolute, 'xb');
        if (! $stream) {
            throw new ProcessingFailure('The logo could not be stored.');
        }
        try {
            try {
                $this->assertInode($stream, $absolute);
                if (fwrite($stream, $bytes) !== strlen($bytes) || ! fflush($stream)) {
                    throw new ProcessingFailure('The logo write was incomplete.');
                }
                $this->assertInode($stream, $absolute);
            } finally {
                fclose($stream);
            }

            if (! hash_equals(hash('sha256', $bytes), hash('sha256', $this->read($absolute, self::MAX_KB)))) {
                throw new ProcessingFailure('The stored logo failed verification.');
            }
        } catch (\Throwable $error) {
            $this->discard($relative);
            throw $error;
        }

        return $relative;
    }

    public function discard(string $relative): void
    {
        if (! in_array(dirname($relative), self::MANAGED_FOLDERS, true)
            || ! Str::isUuid(pathinfo($relative, PATHINFO_FILENAME))
            || ! isset(Images::LOGO_TYPES[pathinfo($relative, PATHINFO_EXTENSION)])) {
            return;
        }

        try {
            $path = $this->absolute($relative);
            clearstatcache(true, $path);
            $named = @lstat($path);
            if ($named && ($named['mode'] & 0170000) === 0100000 && $named['nlink'] === 1 && ($stream = @fopen($path, 'rb'))) {
                try {
                    $this->assertInode($stream, $path);
                    @unlink($path);
                } finally {
                    fclose($stream);
                }
            }
        } catch (RuntimeException) {
            // Keep ambiguous bytes for operator review.
        }
    }

    public function inspect(string $relative, bool $includeBytes = false): array
    {
        try {
            $path = $this->absolute($relative);
            $bytes = $this->read($path, self::LEGACY_KB);
        } catch (RuntimeException $e) {
            return ['status' => $e->getMessage()];
        }

        $extension = strtolower(pathinfo($relative, PATHINFO_EXTENSION));
        $detected = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        $source = ['detected' => $detected, 'sha256' => hash('sha256', $bytes)];
        if (in_array($extension, ['pdf', 'doc', 'docx'], true)) {
            $expected = match ($extension) {
                'pdf' => ['application/pdf'],
                'doc' => ['application/msword', 'application/x-ole-storage', 'application/cdfv2'],
                'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
            };

            return ['status' => in_array($detected, $expected, true) ? 'historical-document' : 'content-mismatch'] + $source;
        }

        if (isset(Images::LOGO_TYPES[$extension]) && $detected !== Images::LOGO_TYPES[$extension]) {
            return ['status' => 'content-mismatch'] + $source;
        }
        if (! isset(Images::LOGO_TYPES[$extension])) {
            return ['status' => 'unsupported-format'] + $source;
        }
        try {
            $type = $this->images->validateLogoBytes($bytes, $extension, self::LEGACY_KB);
        } catch (InvalidArgumentException) {
            return ['status' => 'invalid-raster'] + $source;
        } catch (ProcessingFailure) {
            return ['status' => 'decoder-unavailable'] + $source;
        }

        return ['status' => 'verified-logo', 'type' => $type] + $source + ($includeBytes ? ['bytes' => $bytes] : []);
    }

    private function absolute(string $relative, bool $createFolder = false): string
    {
        if (config('filesystems.disks.public.driver') !== 'local'
            || $relative === '' || preg_match('~[\x00-\x1f\x7f\\\\:?#%]|(^|/)\.{1,2}(/|$)|^/|//~', $relative)) {
            throw new RuntimeException('unsafe-path');
        }

        $root = rtrim(Storage::disk('public')->path(''), DIRECTORY_SEPARATOR);
        if ($createFolder && ! is_dir($root) && ! @mkdir($root, 0755, true) && ! is_dir($root)) {
            throw new RuntimeException('storage-unavailable');
        }
        if (realpath($root) !== $root) {
            throw new RuntimeException(is_dir($root) || is_link($root) ? 'unsafe-path' : 'missing-file');
        }
        foreach (config('filesystems.disks') as $name => $disk) {
            if ($name === 'public' || ($disk['driver'] ?? null) !== 'local' || ! is_string($disk['root'] ?? null)) {
                continue;
            }
            $other = realpath($disk['root']) ?: rtrim($disk['root'], DIRECTORY_SEPARATOR);
            if ($other === $root || str_starts_with($other, $root.'/') || str_starts_with($root, $other.'/')) {
                throw new RuntimeException('unsafe-path');
            }
        }

        $folder = dirname($relative);
        $directory = $folder === '.' ? $root : $root.'/'.$folder;
        if ($createFolder && ! is_dir($directory) && ! @mkdir($directory, 0755) && ! is_dir($directory)) {
            throw new RuntimeException('storage-unavailable');
        }
        if (realpath($directory) !== $directory || is_link($directory)) {
            throw new RuntimeException(file_exists($directory) || is_link($directory) ? 'unsafe-path' : 'missing-file');
        }

        return $root.'/'.$relative;
    }

    private function read(string $path, int $maxKilobytes): string
    {
        clearstatcache(true, $path);
        $named = @lstat($path);
        if (! $named) {
            throw new RuntimeException('missing-file');
        }
        if (($named['mode'] & 0170000) !== 0100000 || $named['nlink'] !== 1) {
            throw new RuntimeException('unsafe-path');
        }

        $stream = @fopen($path, 'rb');
        if (! $stream) {
            throw new RuntimeException('unreadable-file');
        }
        try {
            $size = $this->assertInode($stream, $path);
            if ($size < 1 || $size > $maxKilobytes * 1024) {
                throw new RuntimeException('empty-or-oversize');
            }
            $bytes = stream_get_contents($stream, $maxKilobytes * 1024 + 1);
            if (! is_string($bytes) || strlen($bytes) !== $size || $this->assertInode($stream, $path) !== $size) {
                throw new RuntimeException('unreadable-file');
            }

            return $bytes;
        } finally {
            fclose($stream);
        }
    }

    private function assertInode($stream, string $path): int
    {
        clearstatcache(true, $path);
        $opened = fstat($stream);
        $named = @lstat($path);
        if (! $opened || ! $named || realpath($path) !== $path || ($named['mode'] & 0170000) !== 0100000
            || $named['nlink'] !== 1 || $named['dev'] !== $opened['dev'] || $named['ino'] !== $opened['ino']) {
            throw new RuntimeException('unsafe-path');
        }

        return $opened['size'];
    }
}
