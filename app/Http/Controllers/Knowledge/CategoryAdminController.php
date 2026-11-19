<?php

namespace App\Http\Controllers\Knowledge;

use App\Http\Controllers\Controller;
use App\Http\Requests\Knowledge\CategoryRequest;
use App\Models\KnowledgeAsset;
use App\Models\KnowledgeCategory;
use App\Services\Knowledge\CategoryTree;
use App\Services\Knowledge\Media;
use App\Services\Knowledge\Publishing;
use App\Services\Seo\SeoManager;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CategoryAdminController extends Controller
{
    private function base(): string
    {
        return request()->routeIs('faq.admin.categories.*') ? 'faq.admin.categories' : 'knowledge.admin.categories';
    }

    public function index()
    {
        return view('admin.knowledge.categories', ['categories' => KnowledgeCategory::with('parent')->withCount(['articles', 'faqs'])->orderBy('sort_order')->paginate(30), 'base' => $this->base()]);
    }

    public function create()
    {
        return $this->form(new KnowledgeCategory(['is_visible' => true, 'sort_order' => 0]));
    }

    public function edit(KnowledgeCategory $category)
    {
        return $this->form($category);
    }

    private function form(KnowledgeCategory $category)
    {
        return view('admin.knowledge.category-form', ['category' => $category, 'parents' => KnowledgeCategory::whereKeyNot($category->id ?? 0)->orderBy('name')->get(), 'base' => $this->base(), 'seo' => $category->exists ? app(SeoManager::class)->override('knowledge_category:'.$category->id) : []]);
    }

    public function store(CategoryRequest $request)
    {
        return $this->save($request, new KnowledgeCategory);
    }

    public function update(CategoryRequest $request, KnowledgeCategory $category)
    {
        return $this->save($request, $category);
    }

    private function save(CategoryRequest $request, KnowledgeCategory $category)
    {
        $data = $request->validated();
        DB::transaction(function () use ($data, $category) {
            app(CategoryTree::class)->save($category, Arr::only($data, $category->getFillable()));
            if (! empty($data['featured_image'])) {
                app(Media::class)->store($category, $data['featured_image'], 'featured');
            }
            if (isset($data['seo'])) {
                app(Publishing::class)->saveSeo('knowledge_category:'.$category->id, $data['seo']);
            }
        });

        return redirect()->route($this->base().'.edit', $category)->with('success', 'Shared knowledge and FAQ category saved.');
    }

    public function destroy(KnowledgeCategory $category)
    {
        if ($category->children()->exists() || $category->articles()->withTrashed()->exists() || $category->faqs()->withTrashed()->exists() || KnowledgeAsset::where('category_id', $category->id)->exists()) {
            throw ValidationException::withMessages(['category' => 'This category contains records or media. Hide it or reassign its content instead of deleting it.']);
        }
        $category->delete();

        return back()->with('success', 'Empty category deleted.');
    }
}
