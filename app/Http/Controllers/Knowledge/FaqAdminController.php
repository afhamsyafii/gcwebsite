<?php

namespace App\Http\Controllers\Knowledge;

use App\Http\Requests\Knowledge\ContentRequest;
use App\Models\Faq;
use Illuminate\Http\Request;

class FaqAdminController extends ContentAdminController
{
    public function edit(Faq $faq)
    {
        return $this->editor($faq);
    }

    public function update(ContentRequest $request, Faq $faq)
    {
        return $this->persist($request, $faq->id);
    }

    public function destroy(Request $request, Faq $faq)
    {
        return $this->remove($request, $faq->id);
    }

    public function preview(Faq $faq)
    {
        return view('knowledge.faq', ['faq' => $faq, 'preview' => true, 'renderedAnswer' => preg_replace_callback('~/knowledge-center/media/([1-9][0-9]*)~', fn ($m) => route('knowledge.admin.assets.show', $m[1], absolute: false), $faq->answer)]);
    }
}
