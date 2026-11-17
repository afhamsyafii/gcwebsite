<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Services\CmsPublishing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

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
            'is_active' => 'sometimes|boolean',
        ]);

        app(CmsPublishing::class)->page($request->user(), (string) $request->session()->get('auth_version'), null, $request->only(['page_name', 'slug', 'page_content', 'is_active']));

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
        if ($request->boolean('is_active')) {
            Gate::authorize('pages.publish');
        }
        $data = $request->validate([
            'page_name' => 'sometimes|required|string|max:255',
            'slug' => 'sometimes|nullable|string|unique:pages,slug,'.$page->id,
            'page_content' => 'sometimes|nullable|string',
            'is_active' => 'sometimes|boolean',
            '_content_version' => 'sometimes|required|string|size:64',
        ]);
        app(CmsPublishing::class)->page($request->user(), (string) $request->session()->get('auth_version'), $page->id, $data);

        return redirect()->route('pages.index')->with('success', 'Page updated successfully.');
    }

    public function destroy(Request $request, Page $page)
    {
        app(CmsPublishing::class)->delete($request->user(), (string) $request->session()->get('auth_version'), 'pages', $page->id);

        return redirect()->route('pages.index')->with('success', 'Page deleted successfully.');
    }
}
