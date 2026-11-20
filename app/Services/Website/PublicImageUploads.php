<?php

namespace App\Services\Website;

use App\Models\Product;
use App\Models\Service;
use App\Support\PublicImages;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class PublicImageUploads
{
    public function prepare(array $files, array $folders): array
    {
        $prepared = [];
        try {
            foreach ($files as $field => $f) {
                $ext = strtolower($f->getClientOriginalExtension());
                $types = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif'];
                $size = @getimagesize($f->getRealPath());
                if (! $f->isValid() || ! isset($types[$ext]) || (new \finfo(FILEINFO_MIME_TYPE))->file($f->getRealPath()) !== $types[$ext] || ! $size || $size[0] > 6000 || $size[1] > 6000 || $size[0] * $size[1] > 20000000 || $f->getSize() > 2048 * 1024) {
                    throw ValidationException::withMessages([$field => 'Use a valid JPEG, PNG or GIF within 2 MB and the permitted dimensions.']);
                }
                $folder = $folders[$field];
                if (! in_array($folder, ['service_images', 'service_icons', 'product_logo'], true)) {
                    throw new \RuntimeException;
                }
                $d = Storage::disk('public');
                if (config('filesystems.disks.public.driver') !== 'local' || is_link($d->path($folder))) {
                    throw new \RuntimeException;
                }
                $path = $folder.'/'.Str::uuid().'.'.$ext;
                if ($d->exists($path)) {
                    throw new \RuntimeException;
                }
                $prepared[$field] = $path;
                $stored = $d->putFileAs($folder, $f, basename($path));
                if ($stored !== $path || ! $d->exists($path) || ! hash_equals(hash_file('sha256', $f->getRealPath()), hash('sha256', $d->get($path)))) {
                    throw new \RuntimeException;
                }
            }

            return $prepared;
        } catch (\Throwable $e) {
            $this->discard($prepared);
            if ($e instanceof ValidationException) {
                throw $e;
            }
            throw new ProcessingFailure('Public image storage temporarily unavailable.');
        }
    }

    public function discard(array $prepared): void
    {
        foreach ($prepared as $path) {
            try {
                if (Service::where('file_path', $path)->orWhere('service_icon', $path)->exists() || Product::where('file_path', $path)->exists()) {
                    continue;
                }
                if (PublicImages::path($path)) {
                    Storage::disk('public')->delete($path);
                }
            } catch (\Throwable) { /* Retain unreferenced new bytes for reviewed inventory; never delete old references. */
            }
        }
    }
}
