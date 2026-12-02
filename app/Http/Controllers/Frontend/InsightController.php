<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Insight;
use App\Models\InsightCategory;
use App\Models\InsightTag;
use App\Services\Insights\Article;
use App\Services\Insights\Presentation;
use App\Services\Seo\SeoManager;
use Illuminate\Http\Request;

class InsightController extends Controller
{
    public function index(Request $request, Presentation $presentation)
    {
        $validation = validator($request->query(), [
            'q' => 'nullable|string|max:120',
            'category' => 'nullable|integer|min:1',
            'tag' => 'nullable|integer|min:1',
            'page' => 'nullable|integer|min:1|max:100000',
        ]);
        if (! $request->expectsJson() && $validation->fails()) {
            abort(400, 'Invalid Insights filter or page.');
        }

        $validated = $validation->validate();
        $filters = array_filter([
            'q' => trim($validated['q'] ?? ''),
            'category' => $validated['category'] ?? null,
            'tag' => $validated['tag'] ?? null,
        ], fn ($value) => $value !== null && $value !== '');
        $query = Insight::published()->with('category');
        if (isset($filters['category'])) {
            $query->where('category_id', $filters['category']);
        }
        if (isset($filters['tag'])) {
            $query->whereHas('tags', fn ($tags) => $tags->whereKey($filters['tag']));
        }
        if (isset($filters['q'])) {
            $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['q']).'%';
            $query->where(fn ($q) => $q->whereRaw("title LIKE ? ESCAPE '!'", [$term])->orWhereRaw("content LIKE ? ESCAPE '!'", [$term]));
        }

        $insights = $query->orderByRaw('COALESCE(published_at, created_at) DESC')->orderByDesc('id')
            ->paginate(12, page: (int) ($validated['page'] ?? 1))->appends($filters);
        abort_if($insights->currentPage() > $insights->lastPage(), 404);

        $categories = InsightCategory::whereHas('insights', fn ($q) => $q->published())->orderBy('name')->orderBy('id')->get();
        $topic = isset($filters['tag'])
            ? InsightTag::whereHas('insights', fn ($q) => $q->published())->find($filters['tag'])
            : null;
        $editorialCount = $filters === [] && $insights->currentPage() === 1 ? 4 : 0;
        $stories = $insights->getCollection()->take($editorialCount);
        $catalogue = $insights->getCollection()->skip($editorialCount);

        return view('frontend.insights.index', compact('insights', 'categories', 'filters', 'topic', 'stories', 'catalogue', 'presentation'));
    }

    public function show(Request $request, string $slug, Presentation $presentation, Article $article, SeoManager $seo)
    {
        $insight = Insight::published()->with(['category', 'tags'])->where('slug', $slug)->firstOrFail();
        $request->attributes->set(Insight::class, $insight);
        $tagIds = $insight->tags->modelKeys();
        $related = collect();
        if ($insight->category_id !== null || $tagIds !== []) {
            $related = Insight::published()->with('category')->whereKeyNot($insight->id)
                ->where(function ($query) use ($insight, $tagIds) {
                    if ($insight->category_id !== null) {
                        $query->where('category_id', $insight->category_id);
                    }
                    if ($tagIds !== []) {
                        $query->orWhereHas('tags', fn ($tags) => $tags->whereKey($tagIds));
                    }
                })
                ->orderByRaw('CASE WHEN category_id = ? THEN 0 ELSE 1 END', [$insight->category_id])
                ->orderByRaw('COALESCE(published_at, created_at) DESC')->orderByDesc('id')->limit(3)->get();
        }

        $summary = $presentation->summary($insight, 240);
        $reading = $article->render($insight, $summary['words']);
        $canonical = $seo->canonical($seo->requestOverride('insight:'.$insight->id)['canonical'] ?? null, '/insights/'.$insight->slug);
        $response = response()->view('frontend.insights.show', compact('insight', 'related', 'presentation', 'reading', 'summary', 'canonical'));
        if ($request->isMethod('GET')) {
            $seen = $request->session()->get('insights.views', []);
            $seen = is_array($seen) ? $seen : [];
            $seen = array_filter($seen, fn ($time) => is_int($time) && $time > now()->subMinutes(30)->timestamp);
            if (! isset($seen[$insight->id])) {
                abort_unless($insight->incrementViewCount(), 404);
                $seen[$insight->id] = now()->timestamp;
                $request->session()->put('insights.views', array_slice($seen, -100, null, true));
            }
        }

        return $response;
    }
}
