<?php

namespace App\Http\Controllers\Knowledge;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeFeedback;
use App\Security\Rbac;
use App\Services\Forms\CaptchaScope;
use App\Services\Forms\Recaptcha;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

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
        $scope = $faq ? CaptchaScope::FaqFeedback : CaptchaScope::KnowledgeFeedback;
        $page = $faq ? 'faqs.show' : 'knowledge.show';
        $captcha = app(Recaptcha::class);
        ($faq ? Faq::published() : KnowledgeArticle::published())->where('slug', $slug)->firstOrFail(['id']);
        $key = $request->session()->get('knowledge.feedback_key');
        if (! is_string($key)) {
            $key = (string) Str::uuid();
            $request->session()->put('knowledge.feedback_key', $key);
        }
        try {
            $stamp = $captcha->verifyFor($scope, $request->input('g-recaptcha-response'));
            $id = Rbac::mutate(function () use ($faq, $slug, $data, $key, $captcha, $scope, $stamp) {
                $record = ($faq ? Faq::published() : KnowledgeArticle::published())->where('slug', $slug)->lockForUpdate()->firstOrFail();
                $captcha->assertCurrent($scope, $stamp);
                KnowledgeFeedback::firstOrCreate([($faq ? 'faq_id' : 'article_id') => $record->id, 'fingerprint' => hash_hmac('sha256', $key, config('app.key'))], $data);

                return $record->slug;
            });
        } catch (ValidationException $failure) {
            throw $failure->redirectTo(route($page, $slug));
        }

        return redirect()->route($page, $id)->with('knowledge_feedback', 'Thank you for helping us improve this information.');
    }
}
