<?php

namespace App\Http\Controllers\Knowledge;

use App\Http\Controllers\Controller;
use App\Http\Requests\Knowledge\CategoryRequest;
use App\Models\KnowledgeCategory;
use App\Services\Knowledge\Categories;
use Illuminate\Http\Request;

class CategoryAdminController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['q' => 'nullable|string|max:120']);

        return view('admin.knowledge.categories', ['categories' => KnowledgeCategory::with('parent')->withCount(['articles', 'faqs'])->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%'.$request->input('q').'%'))->orderBy('sort_order')->paginate(20)->withQueryString()]);
    }

    public function create()
    {
        return $this->editor(new KnowledgeCategory);
    }

    public function edit(KnowledgeCategory $category)
    {
        return $this->editor($category);
    }

    private function editor(KnowledgeCategory $category)
    {
        return view('admin.knowledge.category-form', ['category' => $category, 'parents' => KnowledgeCategory::whereKeyNot($category->id ?? 0)->orderBy('name')->get()]);
    }

    public function store(CategoryRequest $request)
    {
        return $this->persist($request, null);
    }

    public function update(CategoryRequest $request, KnowledgeCategory $category)
    {
        return $this->persist($request, $category->id);
    }

    private function persist(CategoryRequest $request, ?int $id)
    {
        $c = app(Categories::class)->save($request->user(), (string) $request->session()->get('auth_version'), $id, $request->validated());

        return redirect()->route('knowledge.admin.categories.edit', $c)->with('success', 'Category saved. Existing content relationships were preserved.');
    }

    public function destroy(Request $request, KnowledgeCategory $category)
    {
        $request->validate(['_version' => 'required|integer|min:1']);
        app(Categories::class)->delete($request->user(), (string) $request->session()->get('auth_version'), $category->id, $request->integer('_version'));

        return redirect()->route('knowledge.admin.categories.index')->with('success', 'Empty category deleted.');
    }
}
