<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    public function index()
    {
        $menus = Menu::orderBy('sort_order')->get();

        return view('admin.menus.index', compact('menus'));
    }

    public function show(Menu $menu)
    {
        return redirect()->route('menu.items.index', $menu);
    }

    public function create()
    {
        return view('admin.menus.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'menu_name' => 'required|string|max:255',
            'location_name' => 'required|string',
            'sort_order' => 'nullable|integer',
            'visibility' => 'nullable|boolean',
        ]);

        Menu::create([
            'menu_name' => $request->menu_name,
            'location_name' => $request->location_name,
            'sort_order' => $request->sort_order ?? 0,
            'visibility' => $request->boolean('visibility'),
        ]);

        return redirect()->route('menus.index')->with('success', 'Menu created successfully');
    }

    public function edit(Menu $menu)
    {
        return view('admin.menus.edit', compact('menu'));
    }

    public function update(Request $request, Menu $menu)
    {
        $request->validate([
            'menu_name' => 'required|string|max:255',
            'location_name' => 'required|string',
            'sort_order' => 'nullable|integer',
            'visibility' => 'nullable|boolean',
        ]);

        $menu->update([
            'menu_name' => $request->menu_name,
            'location_name' => $request->location_name,
            'sort_order' => $request->sort_order ?? 0,
            'visibility' => $request->boolean('visibility'),
        ]);

        return redirect()->route('menus.index')->with('success', 'Menu updated successfully');
    }

    public function destroy(Menu $menu)
    {
        $menu->delete();

        return back()->with('success', 'Menu deleted successfully');
    }
}
