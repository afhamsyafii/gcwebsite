<?php

namespace App\Services\Forms;

use App\Models\CustomForm;
use App\Support\CmsHtml;

class CmsFormBlocks
{
    public const MARKER = '~<p>\s*\[\[form:([a-z0-9]+(?:-[a-z0-9]+)*)\]\]\s*</p>~i';

    public function render(string $content): string
    {
        $content = app(CmsHtml::class)->clean($content);

        return preg_replace_callback(self::MARKER, function ($match) {
            $form = CustomForm::with('fields')->where('slug', $match[1])->where('status', 'published')->first();

            return $form && $form->available() ? view('forms.widget', ['form' => $form, 'preview' => false, 'embedded' => true])->render() : '<p class="text-muted">Form unavailable.</p>';
        }, $content);
    }
}
