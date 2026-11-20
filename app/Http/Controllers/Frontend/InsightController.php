<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Insight;
use App\Models\InsightCategory;
use App\Services\Insights\Presentation;
use Illuminate\Http\Request;

class InsightController extends Controller
{
    public function index(Request $request, Presentation $presentation)
    {
        $filters = $request->validate(['q' => 'nullable|string|max:120', 'category' => 'nullable|integer|min:1', 'page' => 'nullable|integer|min:1|max:100000']);
        $query = Insight::published()->with(['category', 'tags']);
        if (! empty($filters['category'])) {
            $query->where('category_id', $filters['category']);
        }
        if ($request->filled('q')) {
            $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], trim($filters['q'])).'%';
            $query->where(fn ($q) => $q->whereRaw("title LIKE ? ESCAPE '!'", [$term])->orWhereRaw("content LIKE ? ESCAPE '!'", [$term]));
        }
        $insights = $query->orderByRaw('COALESCE(published_at, created_at) DESC')->orderByDesc('id')->paginate(12)->withQueryString();
        $categories = InsightCategory::whereHas('insights', fn ($q) => $q->published())->orderBy('name')->get();
        // No featured flag exists. Spotlight the newest eligible item only on
        // the unfiltered first page; do not invent or persist editorial ranking.
        $spotlight = ! $request->filled('q') && ! $request->filled('category') && $insights->currentPage() === 1 ? $insights->first() : null;

        return view('frontend.insights.index', compact('insights', 'categories', 'spotlight', 'presentation'));
    }

    public function show(Request $request, string $slug, Presentation $presentation)
    {
        $insight = Insight::published()->with(['category', 'tags'])->where('slug', $slug)->firstOrFail();
        $related = Insight::published()->with(['category', 'tags'])->where('category_id', $insight->category_id)->whereKeyNot($insight->id)->orderByRaw('COALESCE(published_at, created_at) DESC')->orderByDesc('id')->limit(3)->get();
        $response = response()->view('frontend.insights.show', compact('insight', 'related', 'presentation'));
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
