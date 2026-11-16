<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\InsightTag;
use Illuminate\Support\Facades\DB;

class TagController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $tags = InsightTag::latest()->get();

        return view('admin.tags.index', [
            'tags' => $tags
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:insight_tags,name',
        ]);

        DB::beginTransaction();

        try {
            InsightTag::create([
                'name' => $request->name
            ]);

            DB::commit();

            return redirect()
                ->route('admin.tags.index')
                ->with('success', 'Tag created successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $tag = InsightTag::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255|unique:insight_tags,name,' . $tag->id,
        ]);

        DB::beginTransaction();

        try {
            $tag->update([
                'name' => $request->name
            ]);

            DB::commit();

            return redirect()
                ->route('admin.tags.index')
                ->with('success', 'Tag updated successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $tag = InsightTag::withCount('insights')->findOrFail($id);

        // Prevent deletion if tag is used in insights
        if ($tag->insights_count > 0) {
            return back()->with('error', 'Cannot delete tag. It is assigned to some insights.');
        }

        $tag->delete();

        return redirect()
            ->route('admin.tags.index')
            ->with('success', 'Tag deleted successfully.');
    }
}
