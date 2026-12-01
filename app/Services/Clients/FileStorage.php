<?php

namespace App\Services\Clients;

use App\Services\ApplicantDocuments;
use App\Services\Branding\Images;
use DOMDocument;
use DOMElement;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use ZipArchive;

final class FileStorage
{
    public const MAX_KB = 4096;

    private const MAX_BYTES = self::MAX_KB * 1024;

    private const IMAGE_TYPES = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg'];

    public function upload(UploadedFile $file, bool $public): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        if (! $file->isValid() || $file->getSize() < 1 || $file->getSize() > self::MAX_BYTES
            || ! in_array($ext, ['pdf', 'docx', ...array_keys(self::IMAGE_TYPES)], true)
            || ($public && ! isset(self::IMAGE_TYPES[$ext]))) {
            $this->invalid('Use JPG, PNG, PDF or non-macro DOCX up to 4 MB. Public branding only accepts JPG or PNG.');
        }

        $path = $file->getRealPath();
        $bytes = $this->read($path);
        if (isset(self::IMAGE_TYPES[$ext])) {
            try {
                app(Images::class)->validate($file, 'logo_path', self::MAX_KB);
            } catch (\InvalidArgumentException) {
                $this->invalid('Use a complete, supported raster image within the allowed dimensions.');
            }
            if ($public) {
                $bytes = $this->encodeLogo($bytes, $ext);
            }
        } else {
            try {
                app(ApplicantDocuments::class)->validate($file, 'client_file', self::MAX_KB);
            } catch (ValidationException) {
                $this->invalid('Use a valid PDF or bounded, non-macro DOCX.');
            }
            if ($ext === 'docx') {
                $this->validateWordPackage($path);
            }
        }

        return [$bytes, $ext];
    }

    private function validateWordPackage(string $path): void
    {
        $archive = new ZipArchive;
        if ($archive->open($path) !== true) {
            $this->invalid('Use a valid DOCX file.');
        }

        try {
            $types = $archive->getFromName('[Content_Types].xml', 65537);
            $xml = new DOMDocument;
            $namespace = 'http://schemas.openxmlformats.org/package/2006/content-types';
            if (! is_string($types) || strlen($types) > 65536
                || ! $xml->loadXML($types, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)
                || $xml->doctype || $xml->documentElement?->localName !== 'Types'
                || $xml->documentElement->namespaceURI !== $namespace) {
                $this->invalid('The DOCX content declaration is invalid.');
            }
            $main = 0;
            foreach ($xml->documentElement->childNodes as $declaration) {
                if (! $declaration instanceof DOMElement) {
                    continue;
                }
                $type = $declaration->getAttribute('ContentType');
                if ($declaration->namespaceURI !== $namespace || ! in_array($declaration->localName, ['Default', 'Override'], true)
                    || preg_match('/macroenabled|vbaproject|activex|oleobject/i', $type)) {
                    $this->invalid('Macro-enabled and embedded executable Office content is not allowed.');
                }
                if (strcasecmp($declaration->getAttribute('PartName'), '/word/document.xml') === 0) {
                    if ($type !== 'application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml') {
                        $this->invalid('Use a non-macro DOCX.');
                    }
                    $main++;
                }
            }
            if ($main !== 1) {
                $this->invalid('The DOCX main document declaration is invalid.');
            }
            for ($index = 0; $index < $archive->numFiles; $index++) {
                $name = $archive->getNameIndex($index);
                if (! is_string($name) || preg_match('~(?:^|/)(?:embeddings|activex|vba[^/]*)(?:/|$)|\.docm$~i', $name)) {
                    $this->invalid('Embedded objects and macros are not allowed.');
                }
            }
        } finally {
            $archive->close();
        }
    }

    private function encodeLogo(string $bytes, string $ext): string
    {
        $image = imagecreatefromstring($bytes);
        $temporary = tmpfile();
        if (! $image || ! $temporary) {
            throw new RuntimeException('Could not prepare branding image.');
        }
        try {
            imagealphablending($image, false);
            imagesavealpha($image, true);
            $encoded = $ext === 'png' ? imagepng($image, $temporary, 6) : imagejpeg($image, $temporary, 88);
            if (! $encoded || ! rewind($temporary)) {
                throw new RuntimeException('Could not encode branding image.');
            }
            $output = stream_get_contents($temporary, self::MAX_BYTES + 1);
            if (! is_string($output) || $output === '' || strlen($output) > self::MAX_BYTES) {
                $this->invalid('The processed branding image exceeds 4 MB. Use a smaller image.');
            }

            return $output;
        } finally {
            fclose($temporary);
        }
    }

    public function path(string $name, bool $createRoot = false): string
    {
        if (! preg_match('/^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}\.(?:jpg|jpeg|png|pdf|docx|doc)$/D', $name)
            || config('filesystems.disks.client_files.driver') !== 'local'
            || config('filesystems.disks.client_files.serve') !== false
            || config('filesystems.disks.client_files.visibility') !== 'private') {
            throw new RuntimeException('Invalid Client file boundary.');
        }

        $disk = Storage::disk('client_files');
        $root = rtrim($disk->path(''), DIRECTORY_SEPARATOR);
        if (is_link($root)) {
            throw new RuntimeException('Client storage cannot be a symbolic link.');
        }
        if ($createRoot && ! is_dir($root) && ! @mkdir($root, 0700, true) && ! is_dir($root)) {
            throw new RuntimeException('Private Client storage is unavailable.');
        }
        $resolved = realpath($root);
        if ($resolved === false || ! is_dir($resolved)) {
            throw new RuntimeException('Private Client storage is unavailable.');
        }
        foreach ([public_path(), public_path('storage'), storage_path('app/public'), config('filesystems.disks.public.root')] as $exposed) {
            if (! is_string($exposed)) {
                continue;
            }
            $exposed = rtrim(realpath($exposed) ?: $exposed, DIRECTORY_SEPARATOR);
            if ($resolved === $exposed || str_starts_with($resolved, $exposed.DIRECTORY_SEPARATOR)
                || str_starts_with($exposed, $resolved.DIRECTORY_SEPARATOR)) {
                throw new RuntimeException('Client storage must be separate from public roots.');
            }
        }

        return $this->checked($resolved, $name);
    }

    private function checked(string $root, string $name): string
    {
        $path = $root.DIRECTORY_SEPARATOR.$name;
        clearstatcache(true, $path);
        if (is_link($path) || (file_exists($path) && (! is_file($path) || realpath($path) !== $path || stat($path)['nlink'] !== 1))) {
            throw new RuntimeException('Unsafe Client file location.');
        }

        return $path;
    }

    public function legacy(string $name): array
    {
        if (! preg_match('~^clients_files/[a-zA-Z0-9_-][a-zA-Z0-9._-]{0,248}\.((?i:jpg|jpeg|png|pdf|doc|docx))$~D', $name, $parts)
            || config('filesystems.disks.public.driver') !== 'local') {
            throw new RuntimeException('unsafe-source');
        }
        $disk = Storage::disk('public');
        $diskRoot = rtrim($disk->path(''), DIRECTORY_SEPARATOR);
        $directory = $disk->path('clients_files');
        if (is_link($diskRoot) || is_link($directory)) {
            throw new RuntimeException('unsafe-source');
        }
        $root = realpath($directory);
        if ($root === false) {
            throw new RuntimeException('missing-source');
        }
        if ($root !== realpath($diskRoot).DIRECTORY_SEPARATOR.'clients_files') {
            throw new RuntimeException('unsafe-source');
        }
        try {
            $path = $this->checked($root, basename($name));
        } catch (RuntimeException) {
            throw new RuntimeException('unsafe-source');
        }
        if (! is_file($path)) {
            throw new RuntimeException('missing-source');
        }

        return [$this->read($path), strtolower($parts[1])];
    }

    public function read(string $path): string
    {
        $stream = @fopen($path, 'rb');
        if ($stream === false) {
            throw new RuntimeException('unreadable-empty-or-oversize');
        }
        try {
            // Validate the opened inode before reading. A renamed link or root
            // between path validation and open must fail closed.
            clearstatcache(true, $path);
            $opened = fstat($stream);
            $named = @lstat($path);
            if (! $opened || ! $named || realpath($path) !== $path
                || ($named['mode'] & 0170000) !== 0100000 || $named['nlink'] !== 1
                || $named['dev'] !== $opened['dev'] || $named['ino'] !== $opened['ino']
                || $opened['size'] < 1 || $opened['size'] > self::MAX_BYTES) {
                throw new RuntimeException('unreadable-empty-or-oversize');
            }
            $bytes = stream_get_contents($stream, self::MAX_BYTES + 1);
            if (! is_string($bytes) || strlen($bytes) !== $opened['size']) {
                throw new RuntimeException('unreadable-empty-or-oversize');
            }

            return $bytes;
        } finally {
            fclose($stream);
        }
    }

    public function imageType(string $path): ?string
    {
        return self::IMAGE_TYPES[pathinfo($path, PATHINFO_EXTENSION)] ?? null;
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages(['file_path' => $message]);
    }
}
