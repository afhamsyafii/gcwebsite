<?php

namespace App\Services\Knowledge;

use DOMDocument;
use DOMElement;
use DOMNode;
use Illuminate\Support\Str;

class RichContent
{
    private array $sanitized = [];

    private array $displayed = [];

    private const TAGS = ['p', 'br', 'h2', 'h3', 'h4', 'h5', 'h6', 'strong', 'b', 'em', 'i', 'u', 's', 'ul', 'ol', 'li', 'blockquote', 'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'a', 'img', 'iframe', 'hr', 'pre', 'code', 'div', 'span', 'section', 'figure', 'figcaption', 'details', 'summary'];

    private const DROP = ['script', 'style', 'template', 'noscript', 'object', 'embed', 'svg', 'math', 'form', 'input', 'button', 'textarea', 'select', 'meta', 'link', 'base'];

    public function sanitize(string $html): string
    {
        $key = hash('sha256', $html);
        if (isset($this->sanitized[$key])) {
            return $this->sanitized[$key];
        }
        [$document, $root] = $this->document($html);
        $this->cleanChildren($root);

        return $this->sanitized[$key] = $this->innerHtml($document, $root);
    }

    public function render(string $html): array
    {
        [$document, $root] = $this->document($this->display($html));
        $toc = [];
        foreach ((new \DOMXPath($document))->query('//*[@id="knowledge-content-root"]//h2 | //*[@id="knowledge-content-root"]//h3') as $heading) {
            $name = trim($heading->textContent);
            $id = 'section-'.(count($toc) + 1).'-'.Str::slug($name);
            $heading->setAttribute('id', $id);
            $toc[] = ['id' => $id, 'title' => $name];
        }

        return ['html' => $this->innerHtml($document, $root), 'toc' => count($toc) >= 3 ? $toc : []];
    }

    public function display(string $html): string
    {
        $key = hash('sha256', $html);
        if (isset($this->displayed[$key])) {
            return $this->displayed[$key];
        }
        [$document, $root] = $this->document($this->sanitize($html));
        foreach (iterator_to_array($root->getElementsByTagName('iframe')) as $frame) {
            $placeholder = $document->createElement('div');
            $placeholder->setAttribute('class', 'knowledge-video');
            $placeholder->setAttribute('data-video-src', $frame->getAttribute('src'));
            $placeholder->setAttribute('data-video-title', $frame->getAttribute('title'));
            $notice = $document->createElement('p');
            $notice->textContent = 'Loading this video shares your network information with '.parse_url($frame->getAttribute('src'), PHP_URL_HOST).'.';
            $button = $document->createElement('button', 'Load video');
            $button->setAttribute('type', 'button');
            $button->setAttribute('class', 'btn btn-secondary');
            $button->setAttribute('data-load-video', '');
            $link = $document->createElement('a', 'Open video on provider website');
            $link->setAttribute('href', $frame->getAttribute('src'));
            $link->setAttribute('target', '_blank');
            $link->setAttribute('rel', 'noopener noreferrer');
            $placeholder->append($notice, $button, $link);
            $frame->parentNode->replaceChild($placeholder, $frame);
        }

        return $this->displayed[$key] = $this->innerHtml($document, $root);
    }

    private function document(string $html): array
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        try {
            $document->loadHTML('<?xml encoding="UTF-8"><!doctype html><html><body><div id="knowledge-content-root">'.$html.'</div></body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        return [$document, $document->getElementById('knowledge-content-root')];
    }

    private function cleanChildren(DOMNode $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $node) {
            if ($node->nodeType === XML_COMMENT_NODE) {
                $parent->removeChild($node);

                continue;
            }
            if (! $node instanceof DOMElement) {
                continue;
            }
            $tag = strtolower($node->tagName);
            if (in_array($tag, self::DROP, true)) {
                $parent->removeChild($node);

                continue;
            }
            $this->cleanChildren($node);
            if (! in_array($tag, self::TAGS, true)) {
                while ($node->firstChild) {
                    $parent->insertBefore($node->firstChild, $node);
                }
                $parent->removeChild($node);

                continue;
            }
            if ($tag === 'iframe') {
                $source = $this->videoSource($node->getAttribute('src'));
                if ($source === null) {
                    $parent->removeChild($node);

                    continue;
                }
                $node->setAttribute('src', $source);
            }
            foreach (iterator_to_array($node->attributes) as $attribute) {
                if (! $this->allowedAttribute($tag, $attribute->name, $attribute->value)) {
                    $node->removeAttribute($attribute->name);
                }
            }
            if ($tag === 'a') {
                $node->setAttribute('rel', 'noopener noreferrer');
            }
            if ($tag === 'img') {
                if (! $node->hasAttribute('src')) {
                    $parent->removeChild($node);

                    continue;
                }
                $node->setAttribute('loading', 'lazy');
                $node->setAttribute('referrerpolicy', 'no-referrer');
            }
            if ($tag === 'iframe') {
                if (! $node->hasAttribute('src')) {
                    $parent->removeChild($node);

                    continue;
                }
                $node->setAttribute('loading', 'lazy');
                $node->setAttribute('referrerpolicy', 'no-referrer');
                $node->setAttribute('sandbox', 'allow-scripts allow-same-origin allow-presentation');
                $node->setAttribute('title', $node->getAttribute('title') ?: 'Embedded video');
                $node->setAttribute('allowfullscreen', '');
            }
        }
    }

    private function allowedAttribute(string $tag, string $name, string $value): bool
    {
        if (in_array($name, ['title', 'alt'], true)) {
            return mb_strlen($value) <= 500;
        }
        if ($name === 'id') {
            return preg_match('/^knowledge-content-[a-zA-Z0-9_-]{1,80}$/D', $value) === 1 && $value !== 'knowledge-content-root';
        }
        if ($name === 'class') {
            return in_array($value, ['knowledge-notice', 'knowledge-warning'], true);
        }
        if ($name === 'style') {
            return preg_match('/^\s*text-align:\s*(left|right|center|justify);?\s*$/D', $value) === 1;
        }
        if ($tag === 'a' && $name === 'target') {
            return in_array($value, ['_blank', '_self'], true);
        }
        if ($tag === 'a' && $name === 'href') {
            return $this->safeLink($value);
        }
        if (in_array($tag, ['th', 'td'], true) && in_array($name, ['colspan', 'rowspan'], true)) {
            return ctype_digit($value) && (int) $value >= 1 && (int) $value <= 20;
        }
        if (in_array($tag, ['img', 'iframe'], true) && in_array($name, ['width', 'height'], true)) {
            return ctype_digit($value) && (int) $value > 0 && (int) $value <= 3000;
        }
        if ($name === 'src' && $tag === 'img') {
            return preg_match('~^/knowledge-center/media/[1-9][0-9]*$~D', $value) === 1
                || ($this->httpsHost($value) === 'bestie.com.my' && ! preg_match('/\.(?:svg|html?|php)(?:$|\?)/i', $value));
        }
        if ($name === 'src' && $tag === 'iframe') {
            $host = $this->httpsHost($value);
            $path = parse_url($value, PHP_URL_PATH);

            return ($host === 'www.youtube-nocookie.com' && preg_match('~^/embed/[A-Za-z0-9_-]+$~D', $path))
                || ($host === 'player.vimeo.com' && preg_match('~^/video/[0-9]+$~D', $path));
        }

        return false;
    }

    private function safeLink(string $value): bool
    {
        if (preg_match('/[\x00-\x20\x7f\\\\]/', $value)) {
            return false;
        }
        if (str_starts_with($value, '#')) {
            return true;
        }
        if (str_starts_with($value, '/') && ! str_starts_with($value, '//')) {
            return true;
        }
        $scheme = strtolower(parse_url($value, PHP_URL_SCHEME) ?? '');

        return in_array($scheme, ['mailto', 'tel'], true)
            || (in_array($scheme, ['http', 'https'], true)
                && filter_var($value, FILTER_VALIDATE_URL)
                && parse_url($value, PHP_URL_USER) === null
                && parse_url($value, PHP_URL_PASS) === null);
    }

    private function httpsHost(string $value): ?string
    {
        return $this->safeLink($value) && parse_url($value, PHP_URL_SCHEME) === 'https' && ! parse_url($value, PHP_URL_QUERY) && ! parse_url($value, PHP_URL_PORT)
            ? strtolower(parse_url($value, PHP_URL_HOST) ?? '') : null;
    }

    private function videoSource(string $value): ?string
    {
        if (! $this->safeLink($value) || parse_url($value, PHP_URL_SCHEME) !== 'https' || parse_url($value, PHP_URL_PORT)) {
            return null;
        }
        $host = strtolower(parse_url($value, PHP_URL_HOST) ?? '');
        $path = parse_url($value, PHP_URL_PATH) ?? '';
        if (in_array($host, ['youtube.com', 'www.youtube.com', 'www.youtube-nocookie.com'], true) && preg_match('~^/embed/[A-Za-z0-9_-]+$~D', $path)) {
            return 'https://www.youtube-nocookie.com'.$path;
        }

        return $host === 'player.vimeo.com' && preg_match('~^/video/[0-9]+$~D', $path) ? 'https://player.vimeo.com'.$path : null;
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
