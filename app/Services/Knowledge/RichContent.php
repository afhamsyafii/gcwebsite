<?php

namespace App\Services\Knowledge;

use App\Support\CmsHtml;
use DOMDocument;
use DOMNode;
use Illuminate\Support\Str;

class RichContent
{
    public function sanitize(string $html): string
    {
        // Reuse the reviewed HTMLPurifier configuration. No editor iframe/script/template execution.
        [$document,$root] = $this->document(app(CmsHtml::class)->clean($html));
        foreach (iterator_to_array($root->getElementsByTagName('img')) as $image) {
            if (! preg_match('~^/knowledge-center/media/[1-9][0-9]*$~D', $image->getAttribute('src'))) {
                $image->parentNode->removeChild($image);
            } else {
                $image->setAttribute('loading', 'lazy');
                $image->setAttribute('referrerpolicy', 'no-referrer');
            }
        }

        return $this->innerHtml($document, $root);
    }

    public function render(string $html): array
    {
        [$document,$root] = $this->document($this->sanitize($html));
        $toc = [];
        foreach ((new \DOMXPath($document))->query('//*[@id="knowledge-content-root"]//h2 | //*[@id="knowledge-content-root"]//h3') as $heading) {
            $title = trim($heading->textContent);
            $id = 'section-'.(count($toc) + 1).'-'.Str::slug($title);
            $heading->setAttribute('id', $id);
            $toc[] = ['id' => $id, 'title' => $title];
        }

        return ['html' => $this->innerHtml($document, $root), 'toc' => count($toc) >= 3 ? $toc : []];
    }

    private function document(string $html): array
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        try {
            $document->loadHTML('<?xml encoding="UTF-8"><html><body><div id="knowledge-content-root">'.$html.'</div></body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        return [$document, $document->getElementById('knowledge-content-root')];
    }

    private function innerHtml(DOMDocument $document, DOMNode $root): string
    {
        $html = '';
        foreach ($root->childNodes as $node) {
            $html .= $document->saveHTML($node);
        }

        return $html;
    }
}
