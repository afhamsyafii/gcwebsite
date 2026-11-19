<?php

namespace App\Services\Forms;

class CmsFormBlocks
{
    public function render(string $content): string
    {
        // Only registered FAQ/form markers are interpreted. Never compile editor-authored Blade/PHP.
        $content = app(\App\Services\Knowledge\FaqSections::class)->expand($content);

        return preg_replace_callback('/\[\[form:([a-z0-9]+(?:-[a-z0-9]+)*)\]\]/', fn ($match) => view('forms.embed', ['slug' => $match[1]])->render(), $content);
    }
}
