<?php

namespace App\Services\Seo;

use App\Models\Page;
use DOMDocument;
use Illuminate\Support\Facades\File;

class CmsDocument
{
    private const ATTRIBUTES = '(?:[^>"\']|"[^"]*"|\'[^\']*\')*';

    private array $documents = [];

    public function forPage(Page $page): array
    {
        return $this->documents[$page->id] ??= $this->prepare(
            File::get(public_path("custom-pages/{$page->id}/index.html")),
            $page->group
                ? route('custom.page.show', ['groupSlug' => $page->group->slug, 'pageSlug' => $page->slug])
                : url('/page-assets/'.$page->id)
        );
    }

    public function prepare(string $html, string $assetBase): array
    {
        $document = ['head' => '<base href="'.e(rtrim($assetBase, '/')).'/">', 'body' => '', 'htmlAttributes' => [], 'bodyAttributes' => [], 'hasMain' => false];
        // Tokenize without reserializing authored markup. Raw-text elements and comments
        // are indivisible, so strings such as "<body>" in scripts remain byte-for-byte intact.
        $pattern = '~<!--.*?-->|<(script|style|textarea|title|template)\b'.self::ATTRIBUTES.'>.*?</\1\s*>|<!doctype\b[^>]*>|</?[a-z][a-z0-9:-]*\b'.self::ATTRIBUTES.'>~is';
        preg_match_all($pattern, $html, $tokens, PREG_OFFSET_CAPTURE);
        $inHead = false;
        $cursor = 0;
        foreach ($tokens[0] as [$token, $offset]) {
            $target = $inHead ? 'head' : 'body';
            $document[$target] .= substr($html, $cursor, $offset - $cursor);
            $cursor = $offset + strlen($token);
            if (preg_match('/^<!doctype\b/i', $token)) {
                continue;
            }
            if (preg_match('/^<\/?(html|head|body)\b/i', $token, $wrapper)) {
                $name = strtolower($wrapper[1]);
                if ($name === 'head') {
                    $inHead = ! str_starts_with($token, '</');
                } elseif (! str_starts_with($token, '</')) {
                    $document[$name.'Attributes'] = $this->attributes($token, $name);
                    if ($name === 'body') {
                        $inHead = false;
                    }
                }

                continue;
            }
            if ($this->isManagedMetadata($token)) {
                continue;
            }
            if (! $inHead && preg_match('/^<main\b/i', $token)) {
                $document['hasMain'] = true;
            }
            $document[$target] .= $token;
        }
        $document[$inHead ? 'head' : 'body'] .= substr($html, $cursor);

        return $document;
    }

    private function attributes(string $token, string $name): array
    {
        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        try {
            $dom->loadHTML('<?xml encoding="UTF-8">'.($name === 'html' ? $token.'<body></body></html>' : '<html>'.$token.'</'.$name.'></body></html>'), LIBXML_NONET);
            $element = $dom->getElementsByTagName($name)->item(0);
            $attributes = [];
            foreach ($element?->attributes ?? [] as $attribute) {
                $attributes[$attribute->name] = $attribute->value;
            }

            return $attributes;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private function isManagedMetadata(string $token): bool
    {
        if (preg_match('/^<(title|base)\b/i', $token)) {
            return true;
        }
        if (! preg_match('~^<(meta|link|script)\b'.self::ATTRIBUTES.'>~is', $token, $opening)) {
            return false;
        }
        $tag = strtolower($opening[1]);
        $attributes = $this->attributes($opening[0], $tag);
        if ($tag === 'script') {
            return strtolower($attributes['type'] ?? '') === 'application/ld+json';
        }
        if ($tag === 'meta') {
            $name = strtolower($attributes['name'] ?? $attributes['property'] ?? '');

            return isset($attributes['charset']) || in_array($name, ['viewport', 'description', 'robots'], true)
                || str_starts_with($name, 'og:') || str_starts_with($name, 'twitter:');
        }

        $relationships = preg_split('/\s+/', strtolower($attributes['rel'] ?? ''));

        return in_array('canonical', $relationships, true);
    }
}
