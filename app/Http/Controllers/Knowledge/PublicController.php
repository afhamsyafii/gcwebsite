<?php

namespace App\Http\Controllers\Knowledge;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeCategory;
use App\Models\Service;
use App\Services\Knowledge\FaqSections;
use App\Services\Knowledge\RichContent;
use App\Services\Knowledge\Search;
use App\Services\Seo\ContentCatalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PublicController extends Controller
{
    public function index()
    {
        $categories = $this->categories();
        $base = KnowledgeArticle::published()->with(['category', 'featuredImage']);
        $featured = (clone $base)->where('is_featured', true)->orderBy('sort_order')->latest('updated_at')->limit(4)->get();
        $recent = (clone $base)->latest('updated_at')->limit(6)->get();
        $popular = (clone $base)->whereHas('feedback', fn ($query) => $query->where('helpful', true))
            ->withCount(['feedback as helpful_count' => fn ($query) => $query->where('helpful', true)])->orderByDesc('helpful_count')->limit(4)->get();
        $faqs = Faq::published()->where('is_featured', true)->orderBy('sort_order')->limit(6)->get();

        return view('knowledge.index', compact('categories', 'featured', 'recent', 'popular', 'faqs'));
    }

    public function category(string $slug, Request $request)
    {
        $category = KnowledgeCategory::visible()->with(['parent.parent', 'image'])->where('slug', $slug)->firstOrFail();
        app(ContentCatalog::class)->useModel($category);
        $filters = $this->filters($request);
        $query = KnowledgeArticle::published()->with(['category', 'featuredImage'])->where('category_id', $category->id);
        if (! empty($filters['q'])) {
            app(Search::class)->filter($query, ['title', 'excerpt', 'content', 'keywords'], $filters['q']);
        }
        $articles = $query->orderBy('sort_order')->latest('updated_at')->paginate(12)->withQueryString();
        $children = KnowledgeCategory::visible()->where('parent_id', $category->id)->withCount(['articles' => fn ($query) => $query->published()])->orderBy('sort_order')->get();
        $faqs = Faq::published()->where('category_id', $category->id)->orderBy('sort_order')->limit(10)->get();

        return view('knowledge.category', compact('category', 'articles', 'children', 'faqs'));
    }

    public function show(string $slug)
    {
        $article = KnowledgeArticle::published()->with(['category.parent.parent', 'author', 'featuredImage', 'assets' => fn ($query) => $query->where('is_active', true)])->where('slug', $slug)->firstOrFail();
        app(ContentCatalog::class)->useModel($article);

        return $this->articleView($article);
    }

    public function articleView(KnowledgeArticle $article, bool $preview = false)
    {
        $rendered = app(RichContent::class)->render($article->content);
        $rendered['html'] = app(FaqSections::class)->expand($rendered['html']);
        if ($preview) {
            $rendered['html'] = preg_replace_callback('~(?:https://bestie\.com\.my)?/knowledge-center/media/([1-9][0-9]*)~', fn ($match) => route('knowledge.admin.assets.show', $match[1], absolute: false), $rendered['html']);
        }
        $related = $article->relatedArticles()->published()->with(['category', 'featuredImage'])->limit(6)->get();
        if ($related->isEmpty()) {
            $related = KnowledgeArticle::published()->with(['category', 'featuredImage'])->where('category_id', $article->category_id)->whereKeyNot($article->id)->limit(3)->get();
        }
        $faqs = $article->faqs()->published()->orderBy('sort_order')->get();
        $previous = KnowledgeArticle::published()->where('category_id', $article->category_id)->where('id', '<', $article->id)->orderByDesc('id')->first();
        $next = KnowledgeArticle::published()->where('category_id', $article->category_id)->where('id', '>', $article->id)->orderBy('id')->first();

        return view('knowledge.article', compact('article', 'rendered', 'related', 'faqs', 'previous', 'next', 'preview'));
    }

    public function search(Request $request, Search $search)
    {
        $filters = $this->filters($request);
        $results = $search->results(trim($filters['q'] ?? ''), $filters['type'] ?? null, $filters['category'] ?? null);
        $categories = $this->categories();

        return view('knowledge.search', compact('results', 'filters', 'categories', 'search'));
    }

    public function suggestions(Request $request, Search $search)
    {
        $filters = $this->filters($request);
        $term = trim($filters['q'] ?? '');
        $results = mb_strlen($term) < 2 ? [] : $search->results($term, null, null, 6)->items();

        return response()->json(array_map(fn ($result) => ['title' => $result->title, 'type' => $result->type, 'url' => $search->url($result)], $results))
            ->header('Cache-Control', 'private, no-store')->header('X-Robots-Tag', 'noindex, follow');
    }

    public function faqs(Request $request)
    {
        $filters = $this->filters($request);
        $query = Faq::published()->with(['category', 'articles' => fn ($query) => $query->published()]);
        if (! empty($filters['q'])) {
            app(Search::class)->filter($query, ['question', 'answer', 'keywords'], $filters['q']);
        }
        if (! empty($filters['category'])) {
            $query->where('category_id', $filters['category']);
        }
        if (! empty($filters['service'])) {
            $query->where('service_id', $filters['service'])->whereHas('service', fn ($query) => $query->where('status', 'active'));
        }
        $faqs = $query->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('id')->paginate(15)->withQueryString();
        $categories = $this->categories();
        $services = Service::where('status', 'active')->orderBy('sort_order')->get();

        return view('knowledge.faqs', compact('faqs', 'categories', 'services'));
    }

    public function faq(string $slug)
    {
        $faq = Faq::published()->with(['category.parent.parent', 'service', 'articles' => fn ($query) => $query->published()])->where('slug', $slug)->firstOrFail();
        app(ContentCatalog::class)->useModel($faq);

        return view('knowledge.faq', ['faq' => $faq, 'preview' => false]);
    }

    private function categories()
    {
        return KnowledgeCategory::visible()->with('image')->withCount(['articles' => fn ($query) => $query->published(), 'faqs' => fn ($query) => $query->published()])->orderBy('sort_order')->orderBy('name')->get();
    }

    private function filters(Request $request): array
    {
        return $request->validate([
            'q' => ['nullable', 'string', 'max:120'], 'type' => ['nullable', Rule::in(['article', 'faq', 'category'])],
            'category' => ['nullable', 'integer', 'min:1'], 'service' => ['nullable', 'integer', 'min:1'],
        ]);
    }
}
