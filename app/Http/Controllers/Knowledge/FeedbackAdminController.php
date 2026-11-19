<?php

namespace App\Http\Controllers\Knowledge;

use App\Http\Controllers\Controller;
use App\Models\KnowledgeFeedback;
use App\Security\Rbac;
use App\Services\Knowledge\Access;
use Illuminate\Http\Request;

class FeedbackAdminController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['type' => 'nullable|in:article,faq', 'record' => 'nullable|integer|min:1', 'helpful' => 'nullable|in:0,1']);
        $q = KnowledgeFeedback::with(['article', 'faq'])->when($request->filled('type'), fn ($q) => $q->whereNotNull($request->input('type').'_id'))->when($request->filled('record') && $request->filled('type'), fn ($q) => $q->where($request->input('type').'_id', $request->integer('record')))->when($request->filled('helpful'), fn ($q) => $q->where('helpful', $request->input('helpful')));

        $summary = ['helpful' => (clone $q)->where('helpful', true)->count(), 'not_helpful' => (clone $q)->where('helpful', false)->count()];

        return view('admin.knowledge.feedback', ['summary' => $summary, 'feedback' => $q->latest()->paginate(25)->withQueryString()]);
    }

    public function destroy(Request $request, KnowledgeFeedback $feedback)
    {
        Rbac::mutate(function () use ($request, $feedback) {
            $actor = Access::actor($request->user(), (string) $request->session()->get('auth_version'), 'knowledge.feedback');
            KnowledgeFeedback::whereKey($feedback->id)->lockForUpdate()->firstOrFail()->delete();
            Rbac::audit('knowledge.feedback.deleted', 'feedback:'.$feedback->id, [], $actor->id);
        });

        return back()->with('success', 'Feedback removed.');
    }
}
