<?php

namespace App\Services\Insights;

use App\Models\Insight;
use App\Support\CmsHtml;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Str;

final class Article
{
    public function __construct(private CmsHtml $html) {}

    public function render(Insight $insight, int $words): array
    {
        $clean = $this->html->cleanArticle($insight->getRawOriginal('content'));
        $document = new DOMDocument;
        $document->loadHTML('<!doctype html><html><head><meta charset="utf-8"></head><body>'.$clean.'</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $body = $document->getElementsByTagName('body')->item(0);
        $xpath = new DOMXPath($document);
        $ids = array_fill_keys([
            'header01', 'header', 'navmenu', 'openSideMenu', 'footer', 'sideMenu',
            'closeSideMenu', 'sideMenuOverlay', 'insight-title', 'insight-contents', 'insight-related', 'insight-url',
        ], true);

        foreach ($xpath->query('.//*[@id]', $body) as $element) {
            $id = $element->getAttribute('id');
            if (isset($ids[$id]) || ! preg_match('/^[\p{L}\p{N}_][\p{L}\p{N}_.:-]{0,95}$/uD', $id)) {
                $element->removeAttribute('id');

                continue;
            }
            $ids[$id] = true;
        }

        $toc = [];
        $previousLevel = 1;
        foreach ($xpath->query('.//*[self::h1 or self::h2 or self::h3 or self::h4 or self::h5 or self::h6]', $body) as $heading) {
            $level = min(max(2, (int) substr($heading->tagName, 1)), $previousLevel + 1);
            $previousLevel = $level;
            if ($heading->tagName !== 'h'.$level) {
                $replacement = $document->createElement('h'.$level);
                foreach ($heading->attributes as $attribute) {
                    $replacement->setAttribute($attribute->name, $attribute->value);
                }
                while ($heading->firstChild) {
                    $replacement->appendChild($heading->firstChild);
                }
                $heading->parentNode->replaceChild($replacement, $heading);
                $heading = $replacement;
            }

            $title = Str::squish($heading->textContent);
            if ($level <= 3 && $title !== '') {
                $toc[] = ['id' => $this->anchor($heading, $title, $ids), 'title' => $title, 'level' => $level];
            }
        }

        foreach ($xpath->query('.//table | .//pre', $body) as $element) {
            $wrapper = $document->createElement('div');
            $wrapper->setAttribute('class', 'insight-scroll-region');
            $wrapper->setAttribute('tabindex', '0');
            $wrapper->setAttribute('role', 'region');
            $wrapper->setAttribute('aria-label', $element->tagName === 'table' ? 'Scrollable table' : 'Scrollable code block');
            $element->parentNode->insertBefore($wrapper, $element);
            $wrapper->appendChild($element);
        }
        foreach ($xpath->query('.//img', $body) as $image) {
            $image->setAttribute('loading', 'lazy');
            $image->setAttribute('decoding', 'async');
        }

        $html = '';
        foreach ($body->childNodes as $node) {
            $html .= $document->saveHTML($node);
        }

        return ['html' => $html, 'toc' => $words >= 180 && count($toc) >= 2 ? $toc : []];
    }

    private function anchor(DOMElement $heading, string $title, array &$ids): string
    {
        if ($heading->hasAttribute('id')) {
            return $heading->getAttribute('id');
        }

        $slug = trim(preg_replace('/[^\p{L}\p{N}]+/u', '-', Str::lower($title)), '-');
        $base = 'insight-section-'.(mb_substr($slug, 0, 64) ?: 'heading');
        $id = $base;
        for ($suffix = 2; isset($ids[$id]); $suffix++) {
            $id = $base.'-'.$suffix;
        }
        $ids[$id] = true;
        $heading->setAttribute('id', $id);

        return $id;
    }
}
