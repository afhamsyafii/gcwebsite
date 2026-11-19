<?php

namespace App\Http\Controllers\Knowledge;

use App\Http\Requests\Knowledge\ContentRequest;
use App\Models\KnowledgeArticle;
use Illuminate\Http\Request;

class ArticleAdminController extends ContentAdminController
{
    public function edit(KnowledgeArticle $article)
    {
        return $this->editor($article);
    }

    public function update(ContentRequest $request, KnowledgeArticle $article)
    {
        return $this->persist($request, $article->id);
    }

    public function destroy(Request $request, KnowledgeArticle $article)
    {
        return $this->remove($request, $article->id);
    }

    public function preview(KnowledgeArticle $article)
    {
        return app(PublicController::class)->articleView($article, true);
    }
}
