<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Service;
use App\Rules\SafeLink;
use Illuminate\Http\Request;

class MenuItemController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index($menu_id)
    {
        $menu = Menu::findOrFail($menu_id);

        $menuItems = MenuItem::where('menu_id', $menu_id)
            ->with('children')
            ->get();

        return view('admin.menu_items.index', compact('menu', 'menuItems'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create($menu_id)
    {
        $menu = Menu::findOrFail($menu_id);
        $parents = MenuItem::where('menu_id', $menu_id)->get();
        $pages = Page::all();
        $services = Service::all();

        return view('admin.menu_items.create', compact('menu', 'parents', 'pages', 'services'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'menu_id' => 'required|exists:menus,id',
            'item_name' => 'required|string|max:255',
            'link_type' => 'required|in:custom,page,internal',
            'custom_url' => ['nullable', 'required_if:link_type,custom', 'max:2048', new SafeLink],
            'internal_url' => ['nullable', 'required_if:link_type,page,internal', 'max:2048', new SafeLink],
            'parent_id' => 'nullable|exists:menu_items,id',
            'url' => 'nullable|string',
            'page_id' => 'nullable|exists:pages,id',
            'sort_order' => 'nullable|integer',
        ]);

        $url = null;

        if ($request->link_type === 'custom') {
            $url = $request->custom_url;
        } else {
            $url = $request->internal_url;
        }

        MenuItem::create([
            'menu_id' => $request->menu_id,
            'item_name' => $request->item_name,
            'parent_id' => $request->parent_id,
            'url' => $url,
            'page_id' => $request->page_id,
            'sort_order' => $request->sort_order ?? 0,
            'visibility' => $request->boolean('visibility'),
        ]);

        return redirect()->route('menu.items.index', $request->menu_id)->with('Success', 'Menu Item created Successfully!');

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
    public function edit(MenuItem $menuItem)
    {
        $menu = $menuItem->menu;
        $parents = MenuItem::where('menu_id', $menu->id)
            ->where('id', '!=', $menuItem->id)
            ->get();

        $pages = Page::all();
        $services = Service::all();

        return view('admin.menu_items.edit', compact('menu', 'parents', 'menuItem', 'pages', 'services'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, MenuItem $menuItem)
    {
        $request->validate([
            'item_name' => 'required|string|max:255',
            'link_type' => 'required|in:custom,page,internal',
            'custom_url' => ['nullable', 'required_if:link_type,custom', 'max:2048', new SafeLink],
            'internal_url' => ['nullable', 'required_if:link_type,page,internal', 'max:2048', new SafeLink],
            'parent_id' => 'nullable|exists:menu_items,id',
            'sort_order' => 'nullable|integer',
        ]);

        $url = null;

        if ($request->link_type === 'custom') {
            $url = $request->custom_url;
        } else {
            $url = $request->internal_url;
        }

        $menuItem->update([
            'item_name' => $request->item_name,
            'parent_id' => $request->parent_id,
            'url' => $url,
            'sort_order' => $request->sort_order ?? 0,
            'visibility' => $request->boolean('visibility'),
            'link_type' => $request->link_type,
        ]);

        return redirect()
            ->route('menu.items.index', $menuItem->menu_id)
            ->with('success', 'Menu item updated successfully');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(MenuItem $menuItem)
    {
        $menu_id = $menuItem->menu_id;
        $menuItem->delete();

        return redirect()
            ->route('menu.items.index', $menu_id)
            ->with('success', 'Menu item deleted');
    }
}
