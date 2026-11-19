<?php

namespace App\Services\Knowledge;

use App\Models\Faq;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeAsset;
use App\Models\KnowledgeCategory;
use App\Security\Rbac;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class Media
{
    public const MIME = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf', 'txt' => 'text/plain'];

    private function disk()
    {
        $cfg = config('filesystems.disks.knowledge_uploads');
        if (($cfg['driver'] ?? '') !== 'local' || ($cfg['serve'] ?? false) || ($cfg['visibility'] ?? '') !== 'private') {
            throw new RuntimeException('Knowledge media requires private local storage.');
        }
        $d = Storage::disk('knowledge_uploads');
        $root = rtrim($d->path(''), DIRECTORY_SEPARATOR);
        if (! is_dir($root) && ! mkdir($root, 0700, true) && ! is_dir($root)) {
            throw new RuntimeException('Private storage unavailable.');
        }
        foreach ([public_path(), storage_path('app/public')] as $public) {
            $p = realpath($public) ?: $public;
            $r = realpath($root);
            if ($r === $p || str_starts_with($r, $p.DIRECTORY_SEPARATOR)) {
                throw new RuntimeException('Knowledge media cannot be publicly exposed.');
            }
        }
        if (is_link($root)) {
            throw new RuntimeException('Private storage links are not allowed.');
        }

        return $d;
    }

    public function path(string $path): string
    {
        if (! preg_match('~^files/[a-f0-9-]{36}\.(jpg|jpeg|png|webp|pdf|txt)$~D', $path)) {
            throw new RuntimeException('Invalid knowledge asset path.');
        }
        $d = $this->disk();
        $root = rtrim($d->path(''), DIRECTORY_SEPARATOR);
        $walk = $root;
        foreach (explode('/', $path) as $part) {
            $walk .= DIRECTORY_SEPARATOR.$part;
            if (is_link($walk)) {
                throw new RuntimeException('Knowledge media links are not allowed.');
            }
        }
        if (file_exists($walk) && (! is_file($walk) || ! str_starts_with(realpath($walk), realpath($root).DIRECTORY_SEPARATOR))) {
            throw new RuntimeException('Invalid knowledge media location.');
        }

        return $walk;
    }

    public function stage(UploadedFile $file, string $role, bool $restricted = false): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $mime = $file->getMimeType();
        if (! isset(self::MIME[$extension]) || self::MIME[$extension] !== $mime || ($role === 'featured' && ! str_starts_with($mime, 'image/')) || $file->getSize() > (str_starts_with($mime, 'image/') ? 5 : 10) * 1024 * 1024) {
            throw ValidationException::withMessages(['media' => 'Use a permitted image (5 MB) or PDF/plain text document (10 MB), with matching extension and MIME.']);
        }
        if (str_starts_with($mime, 'image/')) {
            $dimensions = @getimagesize($file->getRealPath());
            if (! $dimensions || $dimensions[0] > 6000 || $dimensions[1] > 6000 || $dimensions[0] * $dimensions[1] > 20000000) {
                throw ValidationException::withMessages(['media' => 'Use an image of at most 6000 pixels per side / 20 megapixels.']);
            }
        }
        $path = 'files/'.Str::uuid().'.'.$extension;
        DB::table('knowledge_asset_stages')->insert(['path' => $path, 'created_at' => now(), 'updated_at' => now()]);
        try {
            $this->path($path);
            $disk = $this->disk();
            $bytes = $file->getContent();
            if (! $disk->put($path, $bytes) || ! $disk->exists($path) || ! hash_equals(hash('sha256', $bytes), hash('sha256', $disk->get($path)))) {
                throw new RuntimeException('Knowledge media write failed.');
            }

            return ['path' => $path, 'original_name' => Str::limit(preg_replace('/[\x00-\x1f\x7f\/\\\\]/', '', $file->getClientOriginalName()), 200, ''), 'mime_type' => $mime, 'size' => $file->getSize(), 'role' => $role, 'is_active' => true, 'is_restricted' => $role === 'featured' ? false : $restricted];
        } catch (\Throwable $e) {
            $this->cleanup($path);
            throw ValidationException::withMessages(['media' => 'Private media preparation failed; existing files were preserved.']);
        }
    }

    public function attach(KnowledgeArticle|Faq|KnowledgeCategory $owner, array $prepared): KnowledgeAsset
    {
        // Cleanup and publication share the security mutex. An expired preparation
        // can never become a persistent reference after its bytes were removed.
        $journal = DB::table('knowledge_asset_stages')->where('path', $prepared['path'])->lockForUpdate()->first();
        $file = $this->path($prepared['path']);
        if (! $journal || ! is_file($file) || filesize($file) !== (int) $prepared['size']) {
            throw ValidationException::withMessages(['media' => 'Media preparation is no longer available. Upload it again.']);
        }
        $column = match (true) {
            $owner instanceof KnowledgeArticle => 'article_id',$owner instanceof Faq => 'faq_id',default => 'category_id'
        };
        if ($prepared['role'] === 'featured') {
            KnowledgeAsset::where($column, $owner->id)->where('role', 'featured')->update(['role' => 'attachment']);
        }
        $asset = KnowledgeAsset::create($prepared + [$column => $owner->id]);
        DB::table('knowledge_asset_stages')->where('path', $prepared['path'])->delete();

        return $asset;
    }

    public function cleanup(?string $path): bool
    {
        if (! $path) {
            return true;
        }
        try {
            return Rbac::mutate(function () use ($path) {
                if (KnowledgeAsset::where('path', $path)->exists()) {
                    return false;
                }$file = $this->path($path);
                $d = $this->disk();
                if (file_exists($file) && ! $d->delete($path)) {
                    return false;
                }DB::table('knowledge_asset_stages')->where('path', $path)->delete();

                return true;
            });
        } catch (\Throwable) {
            return false;
        }
    }

    public function response(int $id, bool $preview = false)
    {
        return Rbac::mutate(function () use ($id, $preview) {
            $asset = KnowledgeAsset::whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless($asset->is_active, 404);
            abort_unless(count(array_filter([$asset->article_id, $asset->faq_id, $asset->category_id])) === 1, 404);
            if ($preview) {
                $module = $asset->faq_id ? 'faqs' : 'knowledge';
                Access::actor(request()->user(), (string) request()->session()->get('auth_version'), 'knowledge.media', $asset->category_id ? 'knowledge.categories' : $module.'.view');
            } else {
                abort_unless($asset->isPublic(), 404);
            }
            try {
                $path = $this->path($asset->path);
                abort_unless(is_file($path), 404);
                $bytes = file_get_contents($path);
                abort_if($bytes === false, 404);
            } catch (\Throwable) {
                abort(404);
            }
            $ext = strtolower(pathinfo($asset->path, PATHINFO_EXTENSION));
            $mime = self::MIME[$ext];

            return response($bytes, 200, ['Content-Type' => $mime, 'Content-Disposition' => (str_starts_with($mime, 'image/') ? 'inline' : 'attachment').'; filename="knowledge-asset-'.$asset->id.'.'.$ext.'"', 'X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "sandbox; default-src 'none'", 'Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer', 'X-Robots-Tag' => 'noindex, nofollow']);
        });
    }

    public function imageDescriptor(?KnowledgeAsset $asset): ?array
    {
        if (! $asset || ! $asset->isPublic() || ! str_starts_with($asset->mime_type, 'image/')) {
            return null;
        }
        try {
            $file = $this->path($asset->path);

            return is_file($file) ? ['file' => $file, 'root' => $this->disk()->path('')] : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
