<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Insight;
use App\Models\InsightCategory;
use App\Models\InsightTag;
use App\Services\CmsPublishing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class InsightController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Insight::with(['category', 'tags'])
            ->when($request->filled('category'), function ($q) use ($request) {
                $q->where('category_id', $request->category);
            })
            ->when($request->filled('status'), function ($q) use ($request) {
                $q->where('status', $request->status);
            })
            ->latest();

        $insights = $query->paginate(10);

        // Pass to Blade
        return view('admin.insights.index', [
            'insights' => $insights,
            'categories' => InsightCategory::all(), // for filter dropdown
            'tags' => InsightTag::all(),             // optional if needed in the page
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.insights.create', [
            'categories' => InsightCategory::all(),
            'tags' => InsightTag::all(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        if ($request->input('status') === 'published') {
            Gate::authorize('insights.publish');
        }
        $data = $request->validate($this->rules());
        app(CmsPublishing::class)->insight($request->user(), (string) $request->session()->get('auth_version'), null, $data, $request->file('featured_image'));

        return redirect()->route('insights.index')->with('success', 'Insight created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show($slug)
    {
        $insight = Insight::with(['category', 'tags'])
            ->where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        // Only rendered public detail requests own visitor view counting.

        return response()->json($insight);
    }

    public function read(Insight $insight)
    {
        return view('admin.insights.show', ['insight' => $insight->load(['category', 'tags'])]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $insight = Insight::with('tags')->findOrFail($id);
        if ($insight->status === 'published') {
            Gate::authorize('insights.publish');
        }

        return view('admin.insights.edit', [
            'insight' => $insight,
            'categories' => InsightCategory::all(),
            'tags' => InsightTag::all(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        if ($request->input('status') === 'published') {
            Gate::authorize('insights.publish');
        }
        $data = $request->validate($this->rules(true));
        if ($request->boolean('tags_present') && ! array_key_exists('tags', $data)) {
            $data['tags'] = [];
        }
        app(CmsPublishing::class)->insight($request->user(), (string) $request->session()->get('auth_version'), (int) $id, $data, $request->file('featured_image'));

        return redirect()->route('insights.index')->with('success', 'Insight edited successfully.');
    }

    private function rules(bool $updating = false): array
    {
        $required = $updating ? 'sometimes|required' : 'required';

        return [
            'author' => 'sometimes|nullable|string|max:255',
            'category_id' => $required.'|integer|exists:insight_categories,id',
            'title' => $required.'|string|max:255',
            'content' => $required.'|string',
            'status' => ($updating ? 'sometimes|' : '').'required|in:draft,published,archived',
            'featured_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|extensions:jpeg,png,jpg,gif|max:2048',
            'tags' => 'sometimes|nullable|array',
            'tags.*' => 'integer|exists:insight_tags,id',
            'tags_present' => 'sometimes|boolean',
            'meta_title' => 'sometimes|nullable|string|max:255',
            'meta_description' => 'sometimes|nullable|string',
            '_content_version' => 'sometimes|required|string|size:64',
        ];
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, $id)
    {
        app(CmsPublishing::class)->delete($request->user(), (string) $request->session()->get('auth_version'), 'insights', (int) $id);

        return redirect()->route('insights.index')->with('success', 'Insight deleted successfully.');
    }
}
