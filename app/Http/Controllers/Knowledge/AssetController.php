<?php

namespace App\Http\Controllers\Knowledge;

use App\Http\Controllers\Controller;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeAsset;
use App\Services\Knowledge\Media;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AssetController extends Controller
{
    public function show(KnowledgeAsset $asset, Media $media)
    {
        abort_unless($asset->isPublic(), 404);

        return $media->response($asset);
    }

    public function preview(KnowledgeAsset $asset, Media $media)
    {
        abort_unless($asset->article_id ? Gate::allows('knowledge.view') : (Gate::allows('knowledge.categories.manage') || Gate::allows('faq.categories.manage')), 403);

        return $media->response($asset);
    }

    public function store(KnowledgeArticle $article, Request $request, Media $media)
    {
        $data = $request->validate(['file' => ['required', 'file', 'mimes:pdf,txt,jpg,jpeg,png,webp', 'max:10240']]);
        DB::transaction(function () use ($article, $data, $media) {
            $current = KnowledgeArticle::whereKey($article->id)->lockForUpdate()->firstOrFail();
            if ($current->status === 'published') {
                Gate::authorize('knowledge.publish');
            }
            $media->store($current, $data['file'], 'attachment');
        });

        return back()->with('success', 'File uploaded. Its public URL becomes available only while its article is published.');
    }

    public function destroy(KnowledgeAsset $asset)
    {
        abort_unless($asset->article_id, 404);
        DB::transaction(function () use ($asset) {
            $article = KnowledgeArticle::whereKey($asset->article_id)->lockForUpdate()->firstOrFail();
            if ($article->status === 'published') {
                Gate::authorize('knowledge.publish');
            }
            $asset->update(['is_active' => false]);
        });

        return back()->with('success', 'File access withdrawn. The stored file has been preserved.');
    }
}
