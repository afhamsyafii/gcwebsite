<?php

namespace App\Services\Knowledge;

use App\Models\KnowledgeArticle;
use App\Models\KnowledgeAsset;
use App\Models\KnowledgeCategory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Media
{
    public function store(KnowledgeArticle|KnowledgeCategory $owner, UploadedFile $file, string $role): KnowledgeAsset
    {
        $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf', 'text/plain' => 'txt'];
        $mime = $file->getMimeType();
        if (! isset($types[$mime]) || ($role === 'featured' && ! str_starts_with($mime, 'image/'))) {
            throw ValidationException::withMessages(['featured_image' => 'Use a JPEG, PNG or WebP image; attachments also accept PDF and plain text.']);
        }
        $column = $owner instanceof KnowledgeArticle ? 'article_id' : 'category_id';
        if ($role === 'featured') {
            KnowledgeAsset::where($column, $owner->id)->where('role', 'featured')->update(['is_active' => false]);
        }
        $path = $file->storeAs('files', Str::uuid().'.'.$types[$mime], 'knowledge_uploads');

        return KnowledgeAsset::create([
            $column => $owner->id, 'path' => $path,
            'original_name' => Str::limit(preg_replace('/[\x00-\x1f\x7f\/\\\\]/', '', $file->getClientOriginalName()), 200, ''),
            'mime_type' => $mime, 'size' => $file->getSize(), 'role' => $role, 'is_active' => true,
        ]);
    }

    public function response(KnowledgeAsset $asset)
    {
        abort_unless($asset->is_active && Storage::disk('knowledge_uploads')->exists($asset->path), 404);
        $headers = ['Content-Type' => $asset->mime_type, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store', 'Content-Security-Policy' => "default-src 'none'; sandbox"];
        $disposition = str_starts_with($asset->mime_type, 'image/') ? 'inline' : 'attachment';
        if ($disposition === 'attachment') {
            $headers['X-Robots-Tag'] = 'noindex, nofollow';
        }

        return response()->file(Storage::disk('knowledge_uploads')->path($asset->path), $headers)->setContentDisposition($disposition, $asset->original_name)->setPrivate();
    }

    public function imageFiles(?KnowledgeAsset $asset): array
    {
        if (! $asset || ! $asset->is_active || ! str_starts_with($asset->mime_type, 'image/')) {
            return [];
        }
        $domain = rtrim(config('seo.domain'), '/');

        return [$domain.route('knowledge.media', $asset, absolute: false) => [
            'file' => Storage::disk('knowledge_uploads')->path($asset->path),
            'root' => Storage::disk('knowledge_uploads')->path(''),
        ]];
    }
}
