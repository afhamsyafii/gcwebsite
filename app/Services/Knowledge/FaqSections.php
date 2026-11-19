<?php

namespace App\Services\Knowledge;

use App\Models\Faq;
use Illuminate\Http\Request;

class FaqSections
{
    private ?Request $request = null;

    private array $lookups = [];

    private int $sequence = 0;

    private array $visible = [];

    public function remember(iterable $faqs): void
    {
        $this->refreshRequest();
        foreach ($faqs as $faq) {
            $this->visible[$faq->id] = $faq;
        }
    }

    public function schemaHtml(): string
    {
        $this->refreshRequest();
        $html = '';
        foreach ($this->visible as $faq) {
            $html .= '<div class="faq-item"><div class="faq-question">'.e($faq->question).'</div><div class="faq-answer">'.app(RichContent::class)->sanitize($faq->answer).'</div></div>';
        }

        return $html;
    }

    public function expand(string $html): string
    {
        $this->refreshRequest();

        return preg_replace_callback('/\[\[(faq|faq-category):([a-z0-9]+(?:-[a-z0-9]+)*)\]\]/', function ($match) {
            $key = $match[1].':'.$match[2];
            if (! isset($this->lookups[$key])) {
                $query = Faq::published()->with('category')->orderBy('sort_order')->orderBy('id');
                $this->lookups[$key] = $match[1] === 'faq'
                    ? $query->where('slug', $match[2])->get()
                    : $query->whereHas('category', fn ($category) => $category->where('slug', $match[2]))->limit(50)->get();
            }

            return view('components.knowledge.faq-section', ['faqs' => $this->lookups[$key], 'feedback' => false, 'prefix' => 'embedded-'.(++$this->sequence).'-'.$match[2]])->render();
        }, $html);
    }

    private function refreshRequest(): void
    {
        if ($this->request !== request()) {
            $this->request = request();
            $this->lookups = [];
            $this->visible = [];
            $this->sequence = 0;
        }
    }
}
