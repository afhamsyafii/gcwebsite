<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Service;
use App\Rules\SafeLink;
use App\Security\Rbac;
use App\Services\Website\Administration;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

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

    public function store(Request $request)
    {
        $data = $request->validate(['menu_id' => 'required|integer|exists:menus,id'] + $this->rules());

        return $this->persist($request, $data, (int) $data['menu_id']);
    }

    public function edit(MenuItem $menuItem)
    {
        $menu = $menuItem->menu;
        $parents = MenuItem::where('menu_id', $menu->id)->whereKeyNot($menuItem->id)->get();
        $pages = Page::all();
        $services = Service::all();
        $destination = $menuItem->page_id ? $pages->find($menuItem->page_id) : null;
        $pageUrl = $destination ? '/page/'.$destination->slug : null;
        $url = $menuItem->url;
        $linkType = match (true) {
            $pageUrl !== null, $pages->contains(fn (Page $page) => '/page/'.$page->slug === $url),
            $services->contains(fn (Service $service) => '/services/'.$service->service_slug === $url) => 'page',
            default => 'custom',
        };
        $internalUrl = $pageUrl ?? $url;

        return view('admin.menu_items.edit', compact('menu', 'parents', 'menuItem', 'pages', 'services', 'linkType', 'internalUrl'));
    }

    public function update(Request $request, MenuItem $menuItem)
    {
        $data = $request->validate(['_version' => 'required|string|size:64'] + $this->rules());

        return $this->persist($request, $data, $menuItem->menu_id, $menuItem->id);
    }

    private function rules(): array
    {
        return [
            'item_name' => 'required|string|max:255',
            'link_type' => 'required|in:custom,page,internal',
            'custom_url' => ['nullable', 'required_if:link_type,custom', 'string', 'max:255', new SafeLink],
            'internal_url' => ['nullable', 'required_if:link_type,page,internal', 'string', 'max:255', new SafeLink],
            'parent_id' => 'nullable|integer|exists:menu_items,id',
            'page_id' => 'nullable|integer|exists:pages,id',
            'sort_order' => 'nullable|integer',
        ];
    }

    private function persist(Request $request, array $data, int $menuId, ?int $itemId = null)
    {
        Rbac::mutate(function () use ($request, $data, $menuId, $itemId) {
            $actor = Administration::actor($request->user(), (string) $request->session()->get('auth_version'), $itemId ? 'menus.update' : 'menus.create');
            Menu::whereKey($menuId)->lockForUpdate()->firstOrFail();
            $items = MenuItem::where('menu_id', $menuId)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $item = $itemId ? $items->get($itemId) : new MenuItem(['menu_id' => $menuId]);
            abort_if($item === null, 404);
            if ($itemId) {
                abort_unless(hash_equals(Administration::version($item), $data['_version']), 409, 'Menu item changed. Reload before saving.');
            }

            $parentId = $data['parent_id'] ?? null;
            $visited = $itemId ? [$itemId => true] : [];
            for ($id = $parentId; $id !== null; $id = $items[$id]->parent_id) {
                if (isset($visited[$id]) || ! $items->has($id)) {
                    throw ValidationException::withMessages(['parent_id' => 'Choose a parent in this menu that is outside this item’s branch.']);
                }
                $visited[$id] = true;
            }

            $custom = $data['link_type'] === 'custom';
            $url = $custom ? $data['custom_url'] : $data['internal_url'];
            $pageId = null;
            if (! $custom && str_starts_with($url, '/page/')) {
                $pageId = Page::where('slug', substr($url, strlen('/page/')))->lockForUpdate()->value('id');
                if ($pageId === null || (isset($data['page_id']) && (int) $data['page_id'] !== (int) $pageId)) {
                    throw ValidationException::withMessages(['internal_url' => 'Select an existing CMS page.']);
                }
            }

            $item->fill([
                'item_name' => $data['item_name'],
                'parent_id' => $parentId,
                'url' => $url,
                'page_id' => $pageId,
                'sort_order' => $data['sort_order'] ?? 0,
                'visibility' => $request->boolean('visibility'),
            ])->save();
            Rbac::audit($itemId ? 'menu_item.updated' : 'menu_item.created', 'menu_item:'.$item->id, [], $actor->id);
        });

        return redirect()->route('menu.items.index', $menuId)->with('success', $itemId ? 'Menu item updated successfully.' : 'Menu item created successfully.');
    }

    public function destroy(Request $request, MenuItem $menuItem)
    {
        $data = $request->validate(['_version' => 'required|string|size:64']);
        Rbac::mutate(function () use ($request, $menuItem, $data) {
            $actor = Administration::actor($request->user(), (string) $request->session()->get('auth_version'), 'menus.delete');
            Menu::whereKey($menuItem->menu_id)->lockForUpdate()->firstOrFail();
            $current = MenuItem::whereKey($menuItem->id)->lockForUpdate()->firstOrFail();
            abort_unless(hash_equals(Administration::version($current), $data['_version']), 409, 'Menu item changed. Reload before deleting.');
            $current->delete();
            Rbac::audit('menu_item.deleted', 'menu_item:'.$menuItem->id, [], $actor->id);
        });

        return redirect()->route('menu.items.index', $menuItem->menu_id)->with('success', 'Menu item deleted.');
    }
}
