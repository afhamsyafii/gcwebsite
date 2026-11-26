<?php

namespace App\Services\Forms;

use App\Models\CustomForm;
use App\Services\Knowledge\FaqSections;
use App\Support\CmsHtml;

class CmsFormBlocks
{
    public const MARKER = '~<p>\s*\[\[form:([a-z0-9]+(?:-[a-z0-9]+)*)\]\]\s*</p>~i';

    public function render(string $content, bool $customPage = false, bool $preview = false): string
    {
        $html = app(CmsHtml::class);
        $content = $customPage ? $html->cleanPage($content) : $html->clean($content);

        return preg_replace_callback('~<p>\s*\[\[(form|faq|faq-category):([a-z0-9]+(?:-[a-z0-9]+)*)\]\]\s*</p>~i', function ($match) use ($preview) {
            if ($match[1] !== 'form') {
                return app(FaqSections::class)->fragment($match[1], $match[2]);
            }
            $form = CustomForm::with('fields')->where('slug', $match[2])->where('status', 'published')->first();

            return $form && $form->available() ? view('forms.widget', ['form' => $form, 'preview' => $preview, 'embedded' => true])->render() : '<p class="text-muted">Form unavailable.</p>';
        }, $content);
    }
}
