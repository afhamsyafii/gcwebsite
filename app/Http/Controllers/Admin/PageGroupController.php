<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\PageGroup;
use App\Security\Rbac;
use App\Services\CmsPublishing;
use App\Services\CustomPageUrls;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PageGroupController extends Controller
{
    public function index()
    {
        return view('admin.page_groups.index', ['groups' => PageGroup::withCount('pages')->latest()->get()]);
    }

    public function store(Request $request)
    {
        $data = $this->data($request);
        Rbac::mutate(function () use ($request, $data) {
            $actor = $this->actor($request, 'create');
            $slug = $data['slug'] ?: Str::slug($data['group_name']);
            $this->slug($slug);
            app(CustomPageUrls::class)->groupAvailable($slug);
            $group = PageGroup::create(array_replace($data, ['slug' => $slug]));
            Rbac::audit('page-group.created', 'page-group:'.$group->id, [], $actor->id);
        });

        return back()->with('success', 'Page group created.');
    }

    public function update(Request $request, PageGroup $pageGroup)
    {
        $data = $this->data($request);
        Rbac::mutate(function () use ($request, $pageGroup, $data) {
            $actor = $this->actor($request, 'update');
            $group = PageGroup::whereKey($pageGroup->id)->lockForUpdate()->firstOrFail();
            if ($request->filled('_content_version')) {
                abort_unless(hash_equals(CmsPublishing::version($group), $request->input('_content_version')), 409);
            }
            $pages = Page::withTrashed()->where('page_group_id', $group->id)->lockForUpdate()->get();
            if ($pages->contains(fn ($page) => $page->is_active && ! $page->trashed())) {
                Gate::forUser($actor)->authorize('pages.publish');
            }
            $old = $pages->mapWithKeys(fn ($page) => [$page->id => app(CustomPageUrls::class)->paths($page)])->all();
            $slug = $data['slug'] ?: $group->slug;
            if ($slug !== $group->slug) {
                $this->slug($slug);
                app(CustomPageUrls::class)->groupAvailable($slug, $group->id);
            }
            $group->fill($data)->forceFill(['slug' => $slug])->save();
            foreach ($pages as $page) {
                $page->setRelation('group', $group);
                app(CustomPageUrls::class)->available($page);
                if ($old[$page->id] !== app(CustomPageUrls::class)->paths($page)) {
                    app(CustomPageUrls::class)->remember($page, $old[$page->id]);
                }
            }
            Rbac::audit('page-group.updated', 'page-group:'.$group->id, [], $actor->id);
        });

        return back()->with('success', 'Page group updated.');
    }

    public function destroy(Request $request, PageGroup $pageGroup)
    {
        Rbac::mutate(function () use ($request, $pageGroup) {
            $actor = $this->actor($request, 'delete');
            $group = PageGroup::whereKey($pageGroup->id)->lockForUpdate()->firstOrFail();
            $pages = Page::withTrashed()->where('page_group_id', $group->id)->lockForUpdate()->get();
            if ($pages->contains(fn ($page) => ! $page->trashed())) {
                throw ValidationException::withMessages(['group' => 'Move or delete current pages before deleting this group.']);
            }
            if ($pages->contains(fn ($page) => $page->is_active)) {
                Gate::forUser($actor)->authorize('pages.publish');
            }
            foreach ($pages as $page) {
                $oldPaths = app(CustomPageUrls::class)->paths($page);
                $page->forceFill(['page_group_id' => null])->setRelation('group', null);
                app(CustomPageUrls::class)->available($page);
                $page->save();
                app(CustomPageUrls::class)->remember($page, $oldPaths);
            }
            $group->delete();
            Rbac::audit('page-group.deleted', 'page-group:'.$group->id, [], $actor->id);
        });

        return back()->with('success', 'Page group deleted.');
    }

    private function data(Request $request): array
    {
        $data = $request->validate(['group_name' => 'required|string|max:255', 'description' => 'nullable|string|max:10000', 'slug' => 'nullable|string|max:255', '_content_version' => 'sometimes|required|string|size:64']);
        unset($data['_content_version']);
        $data['slug'] ??= '';

        return $data;
    }

    private function slug(string $slug): void
    {
        if (strlen($slug) > 120 || ! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug)) {
            throw ValidationException::withMessages(['slug' => 'Provide a URL of at most 120 characters using lowercase letters, numbers and hyphens.']);
        }
    }

    private function actor(Request $request, string $action)
    {
        $actor = Rbac::actor($request->user(), (string) $request->session()->get('auth_version'));
        Gate::forUser($actor)->authorize('admin');
        Gate::forUser($actor)->authorize('pages.'.$action);

        return $actor;
    }
}
