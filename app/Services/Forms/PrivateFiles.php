<?php

namespace App\Services\Forms;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class PrivateFiles
{
    public function prefix(int $form, string $key): string
    {
        if ($form < 1 || ! preg_match('/^[a-f0-9]{64}$/D', $key)) {
            throw new RuntimeException('Invalid private file namespace.');
        }

        return 'submissions/'.$form.'/'.$key;
    }

    private function disk()
    {
        $config = config('filesystems.disks.form_uploads');
        if (($config['driver'] ?? null) !== 'local' || ($config['serve'] ?? false) || ($config['visibility'] ?? null) !== 'private') {
            throw new RuntimeException('Forms requires private local storage without URL serving.');
        }
        $disk = Storage::disk('form_uploads');
        $root = $disk->path('');
        if (! is_dir($root) && ! mkdir($root, 0700, true) && ! is_dir($root)) {
            throw new RuntimeException('Private storage is unavailable.');
        }
        $actual = realpath($root);
        foreach ([public_path(), storage_path('app/public')] as $exposed) {
            $exposed = realpath($exposed) ?: $exposed;
            if ($actual === $exposed || str_starts_with($actual, $exposed.DIRECTORY_SEPARATOR)) {
                throw new RuntimeException('Forms storage is publicly exposed.');
            }
        }
        if (is_link(rtrim($root, DIRECTORY_SEPARATOR))) {
            throw new RuntimeException('Private storage root cannot be a symlink.');
        }

        return $disk;
    }

    private function checked(string $path): array
    {
        if (! preg_match('~^submissions/[1-9][0-9]*/[a-f0-9]{64}(?:/[a-f0-9-]{36}\.(?:pdf|txt|jpg|jpeg|png|webp|doc|docx))?$~D', $path)) {
            throw new RuntimeException('Invalid private attachment path.');
        }
        $disk = $this->disk();
        $walk = rtrim($disk->path(''), DIRECTORY_SEPARATOR);
        foreach (explode('/', $path) as $part) {
            $walk .= DIRECTORY_SEPARATOR.$part;
            if (is_link($walk)) {
                throw new RuntimeException('Private attachment links are not allowed.');
            }
        }

        return [$disk, $walk];
    }

    public function store(string $prefix, UploadedFile $file): array
    {
        $path = $prefix.'/'.Str::uuid().'.'.strtolower($file->getClientOriginalExtension());
        [$disk] = $this->checked($path);
        $bytes = $file->getContent();
        if (! $disk->put($path, $bytes) || ! $disk->exists($path) || ! hash_equals(hash('sha256', $bytes), hash('sha256', $disk->get($path)))) {
            throw new RuntimeException('Private attachment write failed.');
        }

        return ['path' => $path, 'name' => preg_replace('/[\x00-\x1f\x7f\\\\\/]/', '', basename($file->getClientOriginalName())), 'size' => strlen($bytes), 'mime' => $file->getMimeType()];
    }

    public function bytes(string $path, string $prefix): string
    {
        if (! str_starts_with($path, $prefix.'/')) {
            throw new RuntimeException('Attachment does not belong to this submission.');
        }
        [$disk,$file] = $this->checked($path);
        $root = realpath($disk->path(''));
        $real = realpath($file);
        if (! $real || ! str_starts_with($real, $root.DIRECTORY_SEPARATOR) || ! is_file($real)) {
            throw new RuntimeException('Attachment is unavailable.');
        }

        return $disk->get($path);
    }

    public function remove(string $prefix): bool
    {
        try {
            [$disk,$directory] = $this->checked($prefix);
            if (! file_exists($directory)) {
                return true;
            }
            if (! is_dir($directory)) {
                return false;
            }
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS)) as $entry) {
                if ($entry->isLink()) {
                    return false;
                }
            }

            return $disk->deleteDirectory($prefix) && ! file_exists($directory);
        } catch (\Throwable) {
            return false;
        }
    }
}
