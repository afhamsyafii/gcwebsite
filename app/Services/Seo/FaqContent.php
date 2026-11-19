<?php

namespace App\Services\Seo;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

class FaqContent
{
    public function questions(string $html): array
    {
        if (! preg_match('/faq-item|<details\b/i', $html)) {
            return [];
        }
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        try {
            $document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        $xpath = new DOMXPath($document);
        $items = $xpath->query('//details | //*[contains(concat(" ", normalize-space(@class), " "), " faq-item ")]');
        $questions = [];
        foreach ($items as $item) {
            if ($this->isHidden($item)) {
                continue;
            }
            if ($item->nodeName === 'details') {
                $question = $xpath->query('./summary', $item)->item(0);
                $answer = $item->cloneNode(true);
                foreach (iterator_to_array($answer->childNodes) as $child) {
                    if ($child->nodeName === 'summary') {
                        $answer->removeChild($child);
                    }
                }
            } else {
                $question = $xpath->query('.//*[contains(concat(" ", normalize-space(@class), " "), " faq-question ")]', $item)->item(0);
                $answer = $xpath->query('.//*[contains(concat(" ", normalize-space(@class), " "), " faq-answer ")]', $item)->item(0);
            }
            if (! $question || ! $answer || $this->isHidden($question) || $this->isHidden($answer)) {
                continue;
            }
            $name = $this->visibleText($question);
            $text = $this->visibleText($answer);
            if ($name !== '' && $text !== '' && ! isset($questions[$name])) {
                $questions[$name] = ['@type' => 'Question', 'name' => $name, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $text]];
            }
        }

        return array_values($questions);
    }

    private function isHidden(DOMNode $node): bool
    {
        for ($ancestor = $node; $ancestor instanceof DOMElement; $ancestor = $ancestor->parentNode) {
            if (in_array(strtolower($ancestor->nodeName), ['script', 'style', 'template', 'noscript'], true)
                || $ancestor->hasAttribute('hidden') || $ancestor->getAttribute('aria-hidden') === 'true'
                || preg_match('/(?:^|\s)(?:hidden|d-none|sr-only)(?:\s|$)/', $ancestor->getAttribute('class'))
                || preg_match('/(?:display\s*:\s*none|visibility\s*:\s*hidden)/i', $ancestor->getAttribute('style'))) {
                return true;
            }
        }

        return false;
    }

    private function visibleText(DOMNode $node): string
    {
        if ($this->isHidden($node)) {
            return '';
        }
        if ($node->nodeType === XML_TEXT_NODE) {
            return $node->textContent;
        }
        $text = '';
        foreach ($node->childNodes as $child) {
            $text .= $this->visibleText($child);
            if (in_array($child->nodeName, ['p', 'div', 'br', 'li'], true)) {
                $text .= ' ';
            }
        }

        return trim(preg_replace('/[\s\x{00a0}]+/u', ' ', $text) ?? '');
    }
}
