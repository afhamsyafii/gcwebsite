<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class PageController extends Controller
{
    public function index()
    {
        return view('admin.pages.index', [
            'pages' => Page::all(), // Replace with actual page data retrieval
        ]);
    }

    public function create()
    {
        return view('admin.pages.create');
    }

    public function store(Request $request)
    {
        if ($request->boolean('is_active')) {
            Gate::authorize('pages.publish');
        }
        $request->validate([
            'page_name' => 'required|string|max:255',
            'slug' => 'nullable|string|unique:pages,slug',
            'page_content' => 'nullable|string',
        ]);

        $slug = $request->slug ?? Str::slug($request->page_name);

        Page::create([
            'page_name' => $request->page_name,
            'slug' => $request->slug ?? Str::slug($request->page_name),
            'page_content' => $request->page_content,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('pages.index')->with('success', 'Page created successfully.');
    }

    public function edit(Page $page)
    {
        if ($page->is_active) {
            Gate::authorize('pages.publish');
        }

        return view('admin.pages.edit', compact('page'));
    }

    public function update(Request $request, Page $page)
    {
        if ($page->is_active || $request->boolean('is_active')) {
            Gate::authorize('pages.publish');
        }
        $request->validate([
            'page_name' => 'required|string|max:255',
            'slug' => 'nullable|string|unique:pages,slug,'.$page->id,
            'page_content' => 'nullable|string',
        ]);

        $slug = $request->slug ?? Str::slug($request->page_name);

        $page->update([
            'page_name' => $request->page_name,
            'slug' => $request->slug ?? Str::slug($request->page_name),
            'page_content' => $request->page_content,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('pages.index')->with('success', 'Page updated successfully.');
    }

    public function destroy(Page $page)
    {
        $page->delete();

        return redirect()->route('pages.index')->with('success', 'Page deleted successfully.');
    }
}
