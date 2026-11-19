<?php

namespace App\Http\Controllers\Knowledge;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeFeedback;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class FeedbackController extends Controller
{
    public function article(string $slug, Request $request)
    {
        return $this->save(KnowledgeArticle::published()->where('slug', $slug)->firstOrFail(), $request);
    }

    public function faq(string $slug, Request $request)
    {
        return $this->save(Faq::published()->where('slug', $slug)->firstOrFail(), $request);
    }

    private function save(KnowledgeArticle|Faq $record, Request $request)
    {
        $data = $request->validate(['helpful' => ['required', 'boolean'], 'reason' => ['nullable', 'string', 'max:500']]);
        $column = $record instanceof Faq ? 'faq_id' : 'article_id';
        $sessionKey = $request->session()->get('knowledge.feedback_key', (string) Str::uuid());
        $request->session()->put('knowledge.feedback_key', $sessionKey);
        $fingerprint = hash_hmac('sha256', $sessionKey, config('app.key'));
        KnowledgeFeedback::firstOrCreate([$column => $record->id, 'fingerprint' => $fingerprint], $data);

        return redirect()->route($record instanceof Faq ? 'faqs.show' : 'knowledge.show', $record->slug)->with('knowledge_feedback', 'Thank you for helping us improve this information.');
    }
}
