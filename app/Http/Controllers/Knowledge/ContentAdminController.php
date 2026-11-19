<?php

namespace App\Http\Controllers\Knowledge;

use App\Http\Controllers\Controller;
use App\Http\Requests\Knowledge\ContentRequest;
use App\Models\Faq;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeCategory;
use App\Models\Service;
use App\Services\Knowledge\Publishing;
use App\Services\Knowledge\RelatedContent;
use Illuminate\Http\Request;

class ContentAdminController extends Controller
{
    protected function faq(): bool
    {
        return request()->routeIs('faq.admin.*');
    }

    protected function base(): string
    {
        return $this->faq() ? 'faq.admin' : 'knowledge.admin.articles';
    }

    public function index(Request $request)
    {
        $request->validate(['q' => 'nullable|string|max:120', 'status' => 'nullable|in:draft,published,scheduled,archived', 'category' => 'nullable|integer|min:1']);
        $faq = $this->faq();
        $query = $faq ? Faq::withTrashed() : KnowledgeArticle::withTrashed();
        $label = $faq ? 'question' : 'title';
        $query->with('category')->when($request->filled('q'), fn ($q) => $q->where($label, 'like', '%'.$request->input('q').'%'))->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))->when($request->filled('category'), fn ($q) => $q->where('category_id', $request->integer('category')));

        return view('admin.knowledge.index', ['records' => $query->latest()->paginate(20)->withQueryString(), 'faq' => $faq, 'base' => $this->base(), 'categories' => KnowledgeCategory::orderBy('name')->get()]);
    }

    public function create()
    {
        return $this->editor($this->faq() ? new Faq : new KnowledgeArticle);
    }

    protected function editor(KnowledgeArticle|Faq $record)
    {
        $faq = $record instanceof Faq;
        $relations = app(RelatedContent::class);
        $articles = $record->exists ? ($faq ? $record->articles()->allRelatedIds()->all() : $record->relatedArticles()->allRelatedIds()->all()) : [];
        $faqs = (! $faq && $record->exists) ? $record->faqs()->allRelatedIds()->all() : [];

        return view('admin.knowledge.edit', ['record' => $record, 'faq' => $faq, 'base' => $this->base(), 'categories' => KnowledgeCategory::orderBy('name')->get(), 'services' => Service::orderBy('service_title')->get(['id', 'service_title']), 'articles' => $relations->options('article', $articles, $faq ? null : $record->id), 'faqOptions' => $relations->options('faq', $faqs), 'articleIds' => $articles, 'faqIds' => $faqs]);
    }

    public function store(ContentRequest $request)
    {
        return $this->persist($request, null);
    }

    protected function persist(ContentRequest $request, ?int $id)
    {
        $record = app(Publishing::class)->save($this->faq() ? 'faq' : 'article', $request->user(), (string) $request->session()->get('auth_version'), $id, $request->validated());

        return redirect()->route($this->base().'.edit', $record)->with('success', 'Knowledge content saved. Scheduling follows '.config('app.timezone').'.');
    }

    protected function remove(Request $request, int $id)
    {
        $request->validate(['_version' => 'required|integer|min:1']);
        app(Publishing::class)->archive($this->faq() ? 'faq' : 'article', $request->user(), (string) $request->session()->get('auth_version'), $id, $request->integer('_version'));

        return redirect()->route($this->base().'.index')->with('success', 'Content archived. Records, relationships and private files are retained.');
    }
}
