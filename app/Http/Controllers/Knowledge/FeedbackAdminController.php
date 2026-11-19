<?php

namespace App\Http\Controllers\Knowledge;

use App\Http\Controllers\Controller;
use App\Models\KnowledgeFeedback;
use Illuminate\Http\Request;

class FeedbackAdminController extends Controller
{
    public function index(Request $request)
    {
        $module = $request->routeIs('faq.admin.*') ? 'faq' : 'knowledge';
        $column = $module === 'faq' ? 'faq_id' : 'article_id';
        $data = $request->validate(['helpful' => ['nullable', 'boolean']]);
        $query = KnowledgeFeedback::whereNotNull($column);
        $counts = (clone $query)->selectRaw('helpful, COUNT(*) as total')->groupBy('helpful')->pluck('total', 'helpful');
        $feedback = $query->with(['article' => fn ($query) => $query->withTrashed(), 'faq' => fn ($query) => $query->withTrashed()])
            ->when($request->filled('helpful'), fn ($query) => $query->where('helpful', $data['helpful']))->latest()->paginate(30)->withQueryString();

        return view('admin.knowledge.feedback', compact('feedback', 'counts', 'module'));
    }
}
