<?php

namespace App\Http\Controllers\Knowledge;

use App\Http\Controllers\Controller;
use App\Http\Requests\Knowledge\ContentRequest;
use App\Models\Faq;
use App\Models\KnowledgeCategory;
use App\Services\Knowledge\Publishing;
use App\Services\Knowledge\RelatedContent;
use App\Services\Seo\SeoManager;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FaqAdminController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:120'], 'status' => ['nullable', Rule::in(['draft', 'published', 'archived'])], 'category' => ['nullable', 'integer']]);
        $records = Faq::with('category')->withCount(['feedback as helpful_count' => fn ($query) => $query->where('helpful', true), 'feedback as unhelpful_count' => fn ($query) => $query->where('helpful', false)])
            ->when($filters['q'] ?? null, fn ($query, $term) => $query->where('question', 'like', '%'.$term.'%'))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['category'] ?? null, fn ($query, $category) => $query->where('category_id', $category))
            ->orderBy('sort_order')->latest('updated_at')->paginate(20)->withQueryString();

        return view('admin.knowledge.index', ['records' => $records, 'categories' => KnowledgeCategory::orderBy('name')->get(), 'module' => 'faq', 'base' => 'faq.admin', 'heading' => 'FAQ Management']);
    }

    public function create()
    {
        return $this->form(new Faq(['status' => 'draft', 'is_public' => true, 'sort_order' => 0]));
    }

    public function edit(Faq $faq)
    {
        return $this->form($faq);
    }

    private function form(Faq $record)
    {
        $record->load(['author', 'editor', 'articles']);

        return view('admin.knowledge.content-form', [
            'record' => $record, 'module' => 'faq', 'base' => 'faq.admin',
            'categories' => KnowledgeCategory::orderBy('sort_order')->get(),
            'articleOptions' => app(RelatedContent::class)->options('article', $record->articles->modelKeys()),
            'serviceOptions' => app(RelatedContent::class)->options('service', $record->service_id ? [$record->service_id] : []),
            'seo' => $record->exists ? app(SeoManager::class)->override('faq:'.$record->id) : [],
        ]);
    }

    public function store(ContentRequest $request, Publishing $publishing)
    {
        $faq = new Faq;
        $publishing->save($faq, $request->validated(), $request->user());

        return redirect()->route('faq.admin.edit', $faq)->with('success', 'FAQ saved.');
    }

    public function update(ContentRequest $request, Faq $faq, Publishing $publishing)
    {
        $publishing->save($faq, $request->validated(), $request->user());

        return back()->with('success', 'FAQ saved.');
    }

    public function status(Request $request, Faq $faq, Publishing $publishing)
    {
        $publishing->changeStatus($faq, $request->validate(['status' => ['required', Rule::in(['draft', 'published', 'archived'])], 'published_at' => ['nullable', 'date']]));

        return back()->with('success', 'Publication status updated.');
    }

    public function preview(Faq $faq)
    {
        $faq->load(['category.parent.parent', 'articles' => fn ($query) => $query->published()]);

        return view('knowledge.faq', ['faq' => $faq, 'preview' => true]);
    }

    public function destroy(Faq $faq)
    {
        $faq->delete();

        return back()->with('success', 'FAQ removed from publication and retained in deleted records.');
    }
}
