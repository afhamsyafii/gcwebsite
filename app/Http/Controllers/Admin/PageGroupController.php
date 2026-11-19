<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use App\Models\PageGroup;
use Illuminate\Support\Str;
use App\Http\Controllers\Controller;

class PageGroupController extends Controller
{
    public function index()
    {
        $groups = PageGroup::latest()->get();
        
        return view('admin.page_groups.index', compact('groups'));
    }


    public function store(Request $request)
    {
        $validated = $request->validate([
            'group_name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        PageGroup::create([
            'group_name' => $validated['group_name'],
            'slug' => Str::slug($validated['group_name']),
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()
            ->route('page-groups.index')
            ->with('success', 'Page group created successfully.');
    }



    public function update(Request $request, $id)
    {
        $pageGroup = PageGroup::findOrFail($id);

        $validated = $request->validate([
            'group_name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $pageGroup->update([
            'group_name' => $validated['group_name'],
            'slug' => Str::slug($validated['group_name']),
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()->back()->with('success', 'Updated successfully');
    }


    public function destroy(PageGroup $pageGroup)
    {
        $pageGroup->delete();
        return back()->with('success', 'Page group deleted.');
    }
}
