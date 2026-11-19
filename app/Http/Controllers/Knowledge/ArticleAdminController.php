<?php

namespace App\Http\Controllers\Knowledge;

use App\Http\Controllers\Controller;
use App\Http\Requests\Knowledge\ContentRequest;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeCategory;
use App\Services\Knowledge\Publishing;
use App\Services\Knowledge\RelatedContent;
use App\Services\Seo\SeoManager;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ArticleAdminController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:120'], 'status' => ['nullable', Rule::in(['draft', 'published', 'archived'])], 'category' => ['nullable', 'integer']]);
        $records = KnowledgeArticle::with('category')->withCount(['feedback as helpful_count' => fn ($query) => $query->where('helpful', true), 'feedback as unhelpful_count' => fn ($query) => $query->where('helpful', false)])
            ->when($filters['q'] ?? null, fn ($query, $term) => $query->where('title', 'like', '%'.$term.'%'))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['category'] ?? null, fn ($query, $category) => $query->where('category_id', $category))
            ->orderBy('sort_order')->latest('updated_at')->paginate(20)->withQueryString();

        return view('admin.knowledge.index', ['records' => $records, 'categories' => KnowledgeCategory::orderBy('name')->get(), 'module' => 'knowledge', 'base' => 'knowledge.admin.articles', 'heading' => 'Knowledge Articles']);
    }

    public function create()
    {
        return $this->form(new KnowledgeArticle(['status' => 'draft', 'is_public' => true, 'sort_order' => 0]));
    }

    public function edit(KnowledgeArticle $article)
    {
        return $this->form($article);
    }

    private function form(KnowledgeArticle $record)
    {
        $record->load(['author', 'editor', 'relatedArticles', 'faqs', 'assets' => fn ($query) => $query->where('is_active', true)]);

        return view('admin.knowledge.content-form', [
            'record' => $record, 'module' => 'knowledge', 'base' => 'knowledge.admin.articles',
            'categories' => KnowledgeCategory::orderBy('sort_order')->get(),
            'articleOptions' => app(RelatedContent::class)->options('article', $record->relatedArticles->modelKeys(), $record->id),
            'faqOptions' => app(RelatedContent::class)->options('faq', $record->faqs->modelKeys()),
            'seo' => $record->exists ? app(SeoManager::class)->override('knowledge_article:'.$record->id) : [],
        ]);
    }

    public function store(ContentRequest $request, Publishing $publishing)
    {
        $article = new KnowledgeArticle;
        $publishing->save($article, $request->validated(), $request->user());

        return redirect()->route('knowledge.admin.articles.edit', $article)->with('success', 'Knowledge article saved.');
    }

    public function update(ContentRequest $request, KnowledgeArticle $article, Publishing $publishing)
    {
        $publishing->save($article, $request->validated(), $request->user());

        return back()->with('success', 'Knowledge article saved.');
    }

    public function status(Request $request, KnowledgeArticle $article, Publishing $publishing)
    {
        $publishing->changeStatus($article, $request->validate(['status' => ['required', Rule::in(['draft', 'published', 'archived'])], 'published_at' => ['nullable', 'date']]));

        return back()->with('success', 'Publication status updated.');
    }

    public function preview(KnowledgeArticle $article, PublicController $public)
    {
        $article->load(['category.parent.parent', 'author', 'featuredImage', 'assets' => fn ($query) => $query->where('is_active', true)]);

        return $public->articleView($article, true);
    }

    public function destroy(KnowledgeArticle $article)
    {
        $article->delete();

        return back()->with('success', 'Article removed from publication and retained in deleted records.');
    }
}
