<?php

namespace App\Http\Controllers\Knowledge;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeFeedback;
use App\Security\Rbac;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class FeedbackController extends Controller
{
    public function article(string $slug, Request $request)
    {
        return $this->save(false, $slug, $request);
    }

    public function faq(string $slug, Request $request)
    {
        return $this->save(true, $slug, $request);
    }

    private function save(bool $faq, string $slug, Request $request)
    {
        $data = $request->validate(['helpful' => 'required|boolean', 'reason' => 'nullable|string|max:500']);
        $key = $request->session()->get('knowledge.feedback_key');
        if (! is_string($key)) {
            $key = (string) Str::uuid();
            $request->session()->put('knowledge.feedback_key', $key);
        }
        $id = Rbac::mutate(function () use ($faq, $slug, $data, $key) {
            $record = ($faq ? Faq::published() : KnowledgeArticle::published())->where('slug', $slug)->lockForUpdate()->firstOrFail();
            KnowledgeFeedback::firstOrCreate([($faq ? 'faq_id' : 'article_id') => $record->id, 'fingerprint' => hash_hmac('sha256', $key, config('app.key'))], $data);

            return $record->slug;
        });

        return redirect()->route($faq ? 'faqs.show' : 'knowledge.show', $id)->with('knowledge_feedback', 'Thank you for helping us improve this information.');
    }
}
