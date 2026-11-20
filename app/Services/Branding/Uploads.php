<?php

namespace App\Services\Branding;

use App\Services\Website\ProcessingFailure;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class Uploads
{
    private function path(string $path): string
    {
        clearstatcache(true);
        if (! preg_match('~^company/[a-f0-9-]{36}\.(png|jpe?g|gif|ico)$~D', $path) || ! Str::isUuid(pathinfo($path, PATHINFO_FILENAME)) || config('filesystems.disks.public.driver') !== 'local') {
            throw new ProcessingFailure('Unsafe branding storage configuration.');
        }
        $disk = Storage::disk('public');
        $root = rtrim($disk->path(''), DIRECTORY_SEPARATOR);
        if (! is_dir($root)) {
            throw new ProcessingFailure('Public branding storage unavailable.');
        }
        $real = realpath($root);
        if (! $real || is_link($root)) {
            throw new ProcessingFailure('Branding storage cannot be a symlink.');
        }
        foreach (config('filesystems.disks') as $name => $cfg) {
            if ($name === 'public' || ($cfg['driver'] ?? null) !== 'local' || ! is_string($cfg['root'] ?? null)) {
                continue;
            }
            $private = realpath($cfg['root']) ?: rtrim($cfg['root'], DIRECTORY_SEPARATOR);
            if ($real === $private || str_starts_with($real, $private.DIRECTORY_SEPARATOR) || str_starts_with($private, $real.DIRECTORY_SEPARATOR)) {
                throw new ProcessingFailure('Branding storage must be separate from private disks.');
            }
        }
        $folder = $root.DIRECTORY_SEPARATOR.'company';
        if (is_link($folder) || (file_exists($folder) && ! is_dir($folder))) {
            throw new ProcessingFailure('Unsafe company branding directory.');
        }
        if (! is_dir($folder) && ! mkdir($folder, 0755) && ! is_dir($folder)) {
            throw new ProcessingFailure('Company branding directory unavailable.');
        }
        if (realpath($folder) !== $real.DIRECTORY_SEPARATOR.'company') {
            throw new ProcessingFailure('Company branding directory escaped public storage.');
        }
        $file = $root.DIRECTORY_SEPARATOR.$path;
        if (is_link($file) || (file_exists($file) && (! is_file($file) || realpath($file) !== realpath($folder).DIRECTORY_SEPARATOR.basename($path)))) {
            throw new ProcessingFailure('Unsafe branding file location.');
        }

        return $file;
    }

    public function prepare(array $files): array
    {
        $prepared = [];
        try {
            // All files validate before the first public write.
            foreach ($files as $field => $f) {
                app(Images::class)->validate($f, $field);
            }
            foreach ($files as $field => $f) {
                $path = 'company/'.Str::uuid().'.'.strtolower($f->getClientOriginalExtension());
                $target = $this->path($path);
                $disk = Storage::disk('public');
                if (file_exists($target) || $disk->exists($path)) {
                    throw new ProcessingFailure('Branding path collision.');
                }
                // O_EXCL reserves a new path; even a UUID collision cannot overwrite
                // another request's staged or already-adopted branding file.
                $reservation = @fopen($target, 'x');
                if ($reservation === false) {
                    throw new ProcessingFailure('Branding path could not be reserved safely.');
                }
                fclose($reservation);
                $prepared[$field] = ['path' => $path, 'hash' => hash_file('sha256', $f->getRealPath()), 'size' => $f->getSize()];
                if ($disk->putFileAs('company', $f, basename($path)) !== $path) {
                    throw new ProcessingFailure('Branding write failed.');
                }
            }
            $this->verify($prepared);

            return $prepared;
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['branding' => $e->getMessage()]);
        } catch (\Throwable) {
            // Deliberately retain all staged/historical bytes. There is no
            // complete reference inventory for arbitrary legacy CMS HTML.
            throw new ProcessingFailure('Branding storage could not be verified. Existing branding is retained.');
        }
    }

    public function verify(array $prepared): void
    {
        foreach ($prepared as $field => $p) {
            if (! array_key_exists($field, Images::LIMITS)) {
                throw new ProcessingFailure('Unknown branding field.');
            }
            $path = $this->path($p['path']);
            $disk = Storage::disk('public');
            if (! $disk->exists($p['path']) || ! is_file($path) || filesize($path) !== $p['size'] || ! hash_equals($p['hash'], hash_file('sha256', $path))) {
                throw new ProcessingFailure('Prepared branding content changed or is incomplete.');
            }
        }
    }
}
