<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Insight;
use App\Models\InsightCategory;
use App\Models\InsightTag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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
        $request->validate([
            'author' => 'nullable|string|max:255',
            'category_id' => 'required|exists:insight_categories,id',
            'title' => 'required|string|max:255',
            'content' => 'required',
            'status' => 'required|in:draft,published,archived',
            'featured_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|extensions:jpeg,png,jpg,gif|max:2048',
            'tags' => 'nullable|array',
            'tags.*' => 'exists:insight_tags,id',
        ]);

        DB::beginTransaction();

        try {

            // Upload image
            $imagePath = null;
            if ($request->hasFile('featured_image')) {
                $imagePath = $request->file('featured_image')
                    ->store('insights', 'public');
            }

            $insight = Insight::create([
                'uuid' => Str::uuid(),
                'category_id' => $request->category_id,
                'author' => $request->author,
                'title' => $request->title,
                'slug' => Str::slug($request->title),
                'content' => $request->content,
                'featured_image' => $imagePath,
                'status' => $request->status,
                'published_at' => $request->status === 'published'
                                    ? now()
                                    : null,
                'meta_title' => $request->meta_title,
                'meta_description' => $request->meta_description,
            ]);

            // Sync Tags
            if ($request->tags) {
                $insight->tags()->sync($request->tags);
            }

            DB::commit();

            return redirect()->route('insights.index')->with('success', 'Insight created successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            report($e);

            return response()->json(['error' => 'Unable to complete the request.'], 500);
        }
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

        $insight->increment('view_count');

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
        if ($request->input('status') === 'published' || Insight::findOrFail($id)->status === 'published') {
            Gate::authorize('insights.publish');
        }
        $insight = Insight::findOrFail($id);

        $request->validate([
            'author' => 'nullable|string|max:255',
            'category_id' => 'required|exists:insight_categories,id',
            'title' => 'required|string|max:255',
            'content' => 'required',
            'status' => 'required|in:draft,published,archived',
            'featured_image' => 'nullable|image|max:2048',
            'tags' => 'nullable|array',
            'tags.*' => 'exists:insight_tags,id',
        ]);

        DB::beginTransaction();

        try {

            // Replace image if new one uploaded
            if ($request->hasFile('featured_image')) {

                if ($insight->featured_image) {
                    Storage::disk('public')
                        ->delete($insight->featured_image);
                }

                $imagePath = $request->file('featured_image')
                    ->store('insights', 'public');

                $insight->featured_image = $imagePath;
            }

            $insight->update([
                'category_id' => $request->category_id,
                'author' => $request->author,
                'title' => $request->title,
                'slug' => Str::slug($request->title),
                'content' => $request->content,
                'status' => $request->status,
                'published_at' => $request->status === 'published'
                                    ? now()
                                    : null,
                'meta_title' => $request->meta_title,
                'meta_description' => $request->meta_description,
            ]);

            // Sync Tags
            if ($request->tags) {
                $insight->tags()->sync($request->tags);
            }

            DB::commit();

            return redirect()->route('insights.index')->with('success', 'Insight edited successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            report($e);

            return response()->json(['error' => 'Unable to complete the request.'], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $insight = Insight::findOrFail($id);

        if ($insight->featured_image) {
            Storage::disk('public')
                ->delete($insight->featured_image);
        }

        $insight->tags()->detach();
        $insight->delete();

        return redirect()->route('insights.index')->with('success', 'Insight deleted successfully.');
    }
}
