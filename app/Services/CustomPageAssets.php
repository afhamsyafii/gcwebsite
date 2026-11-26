<?php

namespace App\Services;

use App\Models\Page;
use DOMDocument;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;
use ZipArchive;

final class CustomPageAssets
{
    public const TYPES = [
        'html' => 'text/html; charset=UTF-8', 'htm' => 'text/html; charset=UTF-8',
        'css' => 'text/css; charset=UTF-8', 'js' => 'text/javascript; charset=UTF-8',
        'json' => 'application/json', 'map' => 'application/json', 'txt' => 'text/plain; charset=UTF-8',
        'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif',
        'webp' => 'image/webp', 'svg' => 'image/svg+xml', 'ico' => 'image/x-icon',
        'woff' => 'font/woff', 'woff2' => 'font/woff2', 'ttf' => 'font/ttf', 'otf' => 'font/otf',
        'mp4' => 'video/mp4', 'webm' => 'video/webm',
    ];

    // A path ending in "/" restricts subresources to the current asset tree.
    public function contentPolicy(string $assetBase): string
    {
        return "sandbox allow-scripts; default-src 'none'; script-src {$assetBase} 'unsafe-inline'; style-src {$assetBase} 'unsafe-inline'; img-src {$assetBase} data:; font-src {$assetBase} data:; media-src {$assetBase}; connect-src 'none'; frame-src 'none'; object-src 'none'; base-uri 'none'; form-action 'none'; frame-ancestors 'self'";
    }

    public function pathAllowed(string $path): bool
    {
        if ($path === '' || strlen($path) > 240 || str_contains($path, '\\') || str_contains($path, '%') || str_contains($path, ':')) {
            return false;
        }
        foreach (explode('/', $path) as $segment) {
            if (! preg_match('/^[a-zA-Z0-9_-][a-zA-Z0-9._ -]*$/D', $segment) || rtrim($segment, '. ') !== $segment) {
                return false;
            }
        }

        return true;
    }

    public function privatePath(?string $path): bool
    {
        return is_string($path) && (bool) preg_match('/^custom-pages\/[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/D', $path);
    }

    public function stage(UploadedFile $file, string $type): string
    {
        return $this->stageUpload($file, $type)['path'];
    }

    public function stageUpload(UploadedFile $file, string $type): array
    {
        $field = $type === 'html' ? 'html_file' : 'static_zip';
        $entryFile = 'index.html';
        $path = 'custom-pages/'.Str::uuid();
        $zip = null;
        $opened = false;
        try {
            if ($type === 'html') {
                if ($file->getSize() > config('custom-pages.max_html_bytes')) {
                    throw new RuntimeException('HTML size limit exceeded.');
                }
                $html = file_get_contents($file->getRealPath());
                $this->validateDocument($html, 'html');
            } else {
                if (! class_exists(ZipArchive::class) || $file->getSize() > config('custom-pages.max_archive_bytes')) {
                    throw new RuntimeException('Archive support unavailable or compressed size exceeded.');
                }
                $zip = new ZipArchive;
                if ($zip->open($file->getRealPath(), ZipArchive::CHECKCONS) !== true) {
                    throw new RuntimeException('Invalid archive.');
                }
                $opened = true;
                [$entries, $entryFile] = $this->entries($zip); // Complete metadata/path/type validation before storing anything.
            }
            DB::table('custom_page_file_tasks')->insert(['path' => $path, 'created_at' => now(), 'updated_at' => now()]);
            if ($type === 'html') {
                $this->write($path.'/index.html', $html);
            } else {
                $actualTotal = 0;
                foreach ($entries as [$index, $name, $stat]) {
                    $stream = $zip->getStreamIndex($index);
                    if (! is_resource($stream)) {
                        throw new RuntimeException('Archive entry could not be read.');
                    }
                    try {
                        // Bounded per-file reads: no extractTo, attributes or archive paths reach the filesystem.
                        $bytes = stream_get_contents($stream, config('custom-pages.max_file_bytes') + 1);
                        if (! is_string($bytes) || strlen($bytes) !== $stat['size'] || strlen($bytes) > config('custom-pages.max_file_bytes')) {
                            throw new RuntimeException('Invalid expanded file size.');
                        }
                        $actualTotal += strlen($bytes);
                        if ($actualTotal > config('custom-pages.max_expanded_bytes') || (int) sprintf('%u', crc32($bytes)) !== (int) sprintf('%u', $stat['crc'])) {
                            throw new RuntimeException('Expanded archive limit or integrity failure.');
                        }
                        $this->validateDocument($bytes, strtolower(pathinfo($name, PATHINFO_EXTENSION)));
                        $this->write($path.'/'.$name, $bytes);
                    } finally {
                        fclose($stream);
                    }
                }
            }

            $filename = preg_replace('/[\p{C}]/u', '', $file->getClientOriginalName());

            return [
                'path' => $path,
                'metadata' => [
                    'original_filename' => $filename ? Str::limit($filename, 255, '') : null,
                    'file_size' => $file->getSize(),
                    'entry_file' => $entryFile,
                    'file_count' => isset($entries) ? count($entries) : 1,
                ],
            ];
        } catch (Throwable $error) {
            $this->cleanup($path);
            if ($error instanceof RuntimeException && ! $error instanceof QueryException) {
                throw ValidationException::withMessages([$field => 'The upload could not be safely validated or stored. Existing content is unchanged.']);
            }
            throw $error;
        } finally {
            if ($opened) {
                $zip->close();
            }
        }
    }

    private function entries(ZipArchive $zip): array
    {
        if ($zip->numFiles < 1 || $zip->numFiles > config('custom-pages.max_entries')) {
            throw new RuntimeException('Archive entry limit.');
        }
        $entries = [];
        $seen = [];
        $total = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $name = $stat['name'] ?? '';
            $directory = str_ends_with($name, '/');
            $check = $directory ? substr($name, 0, -1) : $name;
            if (! $stat || ! $this->pathAllowed($check) || isset($seen[strtolower($check)]) || ! $zip->getExternalAttributesIndex($i, $system, $attributes)) {
                throw new RuntimeException('Invalid or duplicate archive path.');
            }
            $seen[strtolower($check)] = true;
            $mode = ($attributes >> 16) & 0170000;
            if (! in_array($mode, [0, $directory ? 0040000 : 0100000], true) || ($stat['encryption_method'] ?? 0) !== 0 || ! in_array($stat['comp_method'], [ZipArchive::CM_STORE, ZipArchive::CM_DEFLATE], true)) {
                throw new RuntimeException('Unsupported archive entry or link.');
            }
            if ($directory) {
                continue;
            }
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $total += $stat['size'];
            if (! isset(self::TYPES[$ext]) || $stat['size'] > config('custom-pages.max_file_bytes') || $total > config('custom-pages.max_expanded_bytes') || $stat['size'] > max(1, $stat['comp_size']) * config('custom-pages.max_ratio')) {
                throw new RuntimeException('Unsupported file type or expanded archive limit.');
            }
            $entries[] = [$i, $name, $stat];
        }
        $names = array_column($entries, 1);
        $entryFile = 'index.html';
        if (! in_array($entryFile, $names, true)) {
            $prefix = explode('/', $names[0] ?? '')[0].'/';
            if (! in_array($prefix.'index.html', $names, true) || array_filter($names, fn ($name) => ! str_starts_with($name, $prefix))) {
                throw new RuntimeException('An index.html at the root or a single wrapper folder is required.');
            }
            $entryFile = $prefix.$entryFile;
            foreach ($entries as &$entry) {
                $entry[1] = substr($entry[1], strlen($prefix));
            }
        }

        return [$entries, $entryFile];
    }

    public function validateDocument(string $bytes, string $extension): void
    {
        if (in_array($extension, ['html', 'htm', 'css', 'js', 'json', 'map', 'txt', 'svg'], true)) {
            if (str_contains($bytes, "\0") || ! mb_check_encoding($bytes, 'UTF-8') || preg_match('/<\?(?:php|=)/i', $bytes)) {
                throw new RuntimeException('Invalid text document.');
            }
        }
        if (in_array($extension, ['html', 'htm', 'svg'], true)) {
            if ($bytes === '' || strlen($bytes) > config('custom-pages.max_html_bytes') || preg_match('/<!ENTITY|<!DOCTYPE[^>]*(?:SYSTEM|PUBLIC)/i', $bytes)) {
                throw new RuntimeException('Invalid document declaration or size.');
            }
            $dom = new DOMDocument;
            $previous = libxml_use_internal_errors(true);
            try {
                $valid = $extension === 'svg' ? $dom->loadXML($bytes, LIBXML_NONET) : $dom->loadHTML($bytes, LIBXML_NONET);
                if (! $valid || $dom->getElementsByTagName('base')->length) {
                    throw new RuntimeException('Invalid document or unsupported base URL.');
                }
                foreach ($dom->getElementsByTagName('meta') as $meta) {
                    if (strtolower($meta->getAttribute('http-equiv')) === 'refresh') {
                        throw new RuntimeException('Automatic document redirects are not supported.');
                    }
                }
            } finally {
                libxml_clear_errors();
                libxml_use_internal_errors($previous);
            }
        }
    }

    private function write(string $path, string $bytes): void
    {
        $disk = Storage::disk('local');
        if (! $disk->put($path, $bytes) || ! $disk->exists($path) || ! hash_equals(hash('sha256', $bytes), hash('sha256', $disk->get($path)))) {
            throw new RuntimeException('Prepared upload could not be verified.');
        }
    }

    public function retire(?string $path): void
    {
        if ($this->privatePath($path)) {
            DB::table('custom_page_file_tasks')->insertOrIgnore(['path' => $path, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function cleanup(?string $path): bool
    {
        if (! $this->privatePath($path)) {
            return false; // Legacy public files need the reviewed migration, never guessed deletion.
        }
        try {
            if (Page::withTrashed()->where('file_path', $path)->exists()) {
                return false;
            }
            $disk = Storage::disk('local');
            if (is_link($disk->path('custom-pages')) || is_link($disk->path($path))) {
                return false;
            }
            if ($disk->directoryExists($path) && ! $disk->deleteDirectory($path)) {
                return false;
            }
            DB::table('custom_page_file_tasks')->where('path', $path)->delete();

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public function file(Page $page, string $asset): string
    {
        abort_unless($this->pathAllowed($asset) && isset(self::TYPES[strtolower(pathinfo($asset, PATHINFO_EXTENSION))]), 404);
        $path = $page->file_path;
        if ($this->privatePath($path)) {
            abort_if(is_link(Storage::disk('local')->path('custom-pages')), 404);
            $root = Storage::disk('local')->path($path);
        } else {
            abort_unless($path === 'custom-pages/'.$page->id, 404);
            abort_if(is_link(public_path('custom-pages')), 404);
            $root = public_path($path);
        }
        // Reject links at every component, including the root itself.
        $walk = $root;
        abort_if(is_link($walk), 404);
        foreach (explode('/', $asset) as $part) {
            $walk .= DIRECTORY_SEPARATOR.$part;
            abort_if(is_link($walk), 404);
        }
        $directory = realpath($root);
        $file = realpath($walk);
        abort_unless($directory && $file && str_starts_with($file, $directory.DIRECTORY_SEPARATOR) && is_file($file), 404);

        return $file;
    }
}
