<?php

namespace App\Services\Website;

use App\Models\Accomplishment;
use App\Models\CorporateProfile;
use App\Models\Employee;
use App\Models\Institution;
use App\Models\Partner;
use App\Models\Product;
use App\Models\Service;
use App\Services\Branding\Images;
use App\Support\PublicImages;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class PublicImageUploads
{
    public function prepare(array $files, array $folders, int $maxKilobytes = 2048): array
    {
        $prepared = [];
        try {
            foreach ($files as $field => $f) {
                $folder = $folders[$field];
                if (in_array($folder, OrganisationLogoFiles::MANAGED_FOLDERS, true)) {
                    $prepared[$field] = app(OrganisationLogoFiles::class)->prepare($f, $folder, $field);

                    continue;
                }
                $ext = strtolower($f->getClientOriginalExtension());
                $types = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif'];
                $size = @getimagesize($f->getRealPath());
                if (! $f->isValid() || ! isset($types[$ext]) || (new \finfo(FILEINFO_MIME_TYPE))->file($f->getRealPath()) !== $types[$ext] || ! $size || $size[0] > 6000 || $size[1] > 6000 || $size[0] * $size[1] > 20000000 || $f->getSize() > $maxKilobytes * 1024) {
                    throw ValidationException::withMessages([$field => 'Use a valid image within '.($maxKilobytes / 1024).' MB and the permitted dimensions.']);
                }
                if (! in_array($folder, ['service_images', 'service_icons', 'product_logo', 'accomplishments_files', 'employee_images', 'corporate_images'], true)) {
                    throw new \RuntimeException;
                }
                if (in_array($folder, ['employee_images', 'corporate_images'], true)) {
                    try {
                        app(Images::class)->validate($f, 'logo_path');
                    } catch (\InvalidArgumentException) {
                        throw ValidationException::withMessages([$field => 'Use a complete supported raster image.']);
                    }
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
                if (Service::where('file_path', $path)->orWhere('service_icon', $path)->exists()
                    || Product::where('file_path', $path)->exists()
                    || Institution::where('file_path', $path)->exists()
                    || Partner::where('file_path', $path)->exists()
                    || Accomplishment::where('file_path', $path)->exists()
                    || $this->hasCorporateOrEmployeeReference($path)) {
                    continue;
                }
                if (in_array(dirname($path), OrganisationLogoFiles::MANAGED_FOLDERS, true)) {
                    app(OrganisationLogoFiles::class)->discard($path);
                } elseif (PublicImages::path($path)) {
                    Storage::disk('public')->delete($path);
                }
            } catch (\Throwable) { /* Retain unreferenced new bytes for reviewed inventory; never delete old references. */
            }
        }
    }

    private function hasCorporateOrEmployeeReference(string $path): bool
    {
        if (str_starts_with($path, 'employee_images/')) {
            return Employee::where('file_path', $path)->exists();
        }

        if (! str_starts_with($path, 'corporate_images/')) {
            return false;
        }

        $profile = CorporateProfile::current();
        foreach (CorporateProfile::IMAGE_FIELDS as $field) {
            if ($profile->{$field.'_image_path'} === $path) {
                return true;
            }
        }

        return collect($profile->milestones)->contains(fn (array $row) => ($row['image_path'] ?? null) === $path);
    }
}
