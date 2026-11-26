<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Accomplishment;
use App\Models\Page;
use App\Models\PageGroup;
use App\Models\Product;
use App\Models\Service;
use App\Services\CmsPublishing;
use App\Support\PublicImages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PageController extends Controller
{
    public function index(?PageGroup $group = null)
    {
        return view('admin.pages.index', ['group' => $group, 'pages' => Page::with('group')->when($group, fn ($q) => $q->where('page_group_id', $group->id))->latest()->get()]);
    }

    public function create(?PageGroup $group = null)
    {
        return $this->editor('create', new Page, $group);
    }

    public function edit(Page $page)
    {
        if ($page->is_active) {
            Gate::authorize('pages.publish');
        }

        return $this->editor('edit', $page, $page->group);
    }

    private function editor(string $view, Page $page, ?PageGroup $group)
    {
        $media = collect([
            Product::active()->whereNotNull('file_path')->latest('id')->limit(50)->get(['product_name as label', 'file_path']),
            Service::whereNotNull('file_path')->latest('id')->limit(25)->get(['service_title as label', 'file_path']),
            Accomplishment::where('is_active', true)->whereNotNull('file_path')->latest('id')->limit(25)->get(['accomplishment_name as label', 'file_path']),
        ])->collapse()->map(fn ($item) => [
            'title' => $item->label,
            'value' => PublicImages::availableUrl($item->file_path),
        ])->filter(fn ($item) => $item['value'] !== null)->unique('value')->values();

        return view('admin.pages.'.$view, [
            'page' => $page,
            'group' => $group,
            'groups' => PageGroup::orderBy('group_name')->get(),
            'media' => $media,
        ]);
    }

    private function data(Request $request, ?Page $page = null): array
    {
        $required = $page ? 'sometimes|required' : 'required';
        $slug = ['sometimes', 'nullable', 'string', 'max:255', Rule::unique('pages', 'slug')->ignore($page?->id)];
        if ($request->filled('slug') && $request->input('slug') !== $page?->slug) {
            $slug[] = 'max:120';
            $slug[] = 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D';
        }

        return $request->validate([
            'page_name' => $required.'|string|max:255',
            'slug' => $slug,
            'page_group_id' => 'sometimes|nullable|integer|exists:page_groups,id',
            'page_type' => 'sometimes|required|in:wysiwyg,html,static',
            'page_content' => 'sometimes|nullable|string|max:1000000',
            'content_width' => 'sometimes|required|in:contained,wide',
            'after_save' => 'sometimes|required|in:preview',
            'is_active' => 'sometimes|boolean',
            '_content_version' => 'sometimes|required|string|size:64',
            'html_file' => 'nullable|file|mimes:html,htm,txt|extensions:html,htm|max:5120',
            'static_zip' => 'nullable|file|mimes:zip|extensions:zip|max:51200',
            'file_path' => 'prohibited',
        ]);
    }

    public function store(Request $request, CmsPublishing $publishing)
    {
        $data = $this->data($request);
        if (isset($data['after_save'])) {
            Gate::authorize('pages.view');
        }
        $page = $publishing->page($request->user(), (string) $request->session()->get('auth_version'), null, $data, $request->file('html_file'), $request->file('static_zip'));

        return $this->saved($page, 'Page created successfully.', isset($data['after_save']));
    }

    public function update(Request $request, Page $page, CmsPublishing $publishing)
    {
        $data = $this->data($request, $page);
        if (isset($data['after_save'])) {
            Gate::authorize('pages.view');
        }
        $page = $publishing->page($request->user(), (string) $request->session()->get('auth_version'), $page->id, $data, $request->file('html_file'), $request->file('static_zip'));

        return $this->saved($page, 'Page updated successfully.', isset($data['after_save']));
    }

    public function destroy(Request $request, Page $page, CmsPublishing $publishing)
    {
        $group = $page->page_group_id;
        $publishing->delete($request->user(), (string) $request->session()->get('auth_version'), 'pages', $page->id);

        return $group ? redirect()->route('custom.pages.index', $group)->with('success', 'Page deleted. Retained content is no longer public.') : redirect()->route('pages.index')->with('success', 'Page deleted.');
    }

    private function saved(Page $page, string $message, bool $preview)
    {
        if ($preview) {
            return redirect()->route('custom.pages.preview', $page);
        }

        return $page->page_group_id ? redirect()->route('custom.pages.index', $page->page_group_id)->with('success', $message) : redirect()->route('pages.index')->with('success', $message);
    }
}
