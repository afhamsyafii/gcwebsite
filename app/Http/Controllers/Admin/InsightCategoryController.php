<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\InsightCategory;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class InsightCategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('admin.categories.index', [
            'category' => InsightCategory::all()   // Fixed variable name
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
            'name' => 'required|string|max:255|unique:insight_categories,name',
        ]);

        DB::beginTransaction();

        try {

            InsightCategory::create([
                'name' => $request->name,
            ]);

            DB::commit();

            return redirect()
                ->route('categories.index')
                ->with('success', 'Category created successfully.');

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
        $category = InsightCategory::findOrFail($id);

        return view('categories.edit', [
            'category' => $category   // Proper naming
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $category = InsightCategory::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255|unique:insight_categories,name,' . $category->id,
        ]);

        DB::beginTransaction();

        try {

            $category->update([
                'name' => $request->name,
            ]);

            DB::commit();

            return redirect()
                ->route('categories.index')
                ->with('success', 'Category updated successfully.');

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
        $category = InsightCategory::withCount('insights')
                        ->findOrFail($id);

        // Prevent deletion if category still used
        if ($category->insights_count > 0) {
            return back()->with(
                'error',
                'Cannot delete category. It is still assigned to insights.'
            );
        }

        $category->delete();

        return redirect()
            ->route('categories.index')
            ->with('success', 'Category deleted successfully.');
    }
}
