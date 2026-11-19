<?php

namespace App\Http\Controllers\Knowledge;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeAsset;
use App\Models\KnowledgeCategory;
use App\Security\Rbac;
use App\Services\Knowledge\Access;
use App\Services\Knowledge\Categories;
use App\Services\Knowledge\Media;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AssetController extends Controller
{
    public function show(KnowledgeAsset $asset)
    {
        return app(Media::class)->response($asset->id);
    }

    public function preview(KnowledgeAsset $asset)
    {
        return app(Media::class)->response($asset->id, true);
    }

    public function destroy(Request $request, KnowledgeAsset $asset)
    {
        $request->validate(['_version' => 'required|integer|min:1']);
        Rbac::mutate(function () use ($request, $asset) {
            $actor = Access::actor($request->user(), (string) $request->session()->get('auth_version'), 'knowledge.media');
            $asset = KnowledgeAsset::whereKey($asset->id)->lockForUpdate()->firstOrFail();
            abort_unless(count(array_filter([$asset->article_id, $asset->faq_id, $asset->category_id])) === 1, 404);
            $owner = $asset->article_id ? KnowledgeArticle::whereKey($asset->article_id)->lockForUpdate()->firstOrFail() : ($asset->faq_id ? Faq::whereKey($asset->faq_id)->lockForUpdate()->firstOrFail() : KnowledgeCategory::whereKey($asset->category_id)->lockForUpdate()->firstOrFail());
            if ($owner instanceof KnowledgeCategory) {
                Gate::forUser($actor)->authorize('knowledge.categories');
                app(Categories::class)->authorizeImpact($actor, $owner);
            } else {
                $module = $owner instanceof Faq ? 'faqs' : 'knowledge';
                Gate::forUser($actor)->authorize($module.'.update');
                if (in_array($owner->status, ['published', 'scheduled'])) {
                    Gate::forUser($actor)->authorize($module.'.publish');
                }
            }
            abort_unless($owner->version === $request->integer('_version'), 409, 'Owner changed. Reload before changing media.');
            $owner->version++;
            $owner->save();
            $asset->is_active = false;
            $asset->save();
            Rbac::audit('knowledge.media.deactivated', 'asset:'.$asset->id, [], $actor->id);
        });

        return back()->with('success', 'Media deactivated. Private file retained for reviewed recovery.');
    }
}
