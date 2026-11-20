<?php

namespace App\Services\Knowledge;

use App\Models\Faq;

class FaqSections
{
    public const MARKER = '~<p>\s*\[\[(faq|faq-category):([a-z0-9]+(?:-[a-z0-9]+)*)\]\]\s*</p>~i';

    public function records(string $type, string $slug)
    {
        $q = Faq::published()->with('category')->orderBy('sort_order')->orderBy('id');

        return ($type === 'faq' ? $q->where('slug', $slug) : $q->whereHas('category', fn ($q) => $q->where('slug', $slug)))->limit(20)->get();
    }

    public function fragment(string $type, string $slug): string
    {
        return view('knowledge.faq-section', ['faqs' => $this->records($type, $slug)])->render();
    }

    public function expand(string $html): string
    {
        return preg_replace_callback(self::MARKER, fn ($m) => $this->fragment($m[1], $m[2]), $html);
    }

    public function fromMarkup(string $html)
    {
        preg_match_all(self::MARKER, $html, $matches, PREG_SET_ORDER);
        $items = collect();
        foreach (array_slice($matches, 0, 20) as $m) {
            $items = $items->merge($this->records($m[1], $m[2]));
        }

        return $items->unique('id')->take(20);
    }
}
