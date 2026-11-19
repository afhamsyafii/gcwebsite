<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KnowledgeFeedback extends Model
{
    protected $table = 'knowledge_feedback';

    protected $fillable = ['article_id', 'faq_id', 'fingerprint', 'helpful', 'reason'];

    protected $hidden = ['fingerprint'];

    protected function casts(): array
    {
        return ['helpful' => 'boolean'];
    }

    public function article()
    {
        return $this->belongsTo(KnowledgeArticle::class, 'article_id');
    }

    public function faq()
    {
        return $this->belongsTo(Faq::class, 'faq_id');
    }
}
