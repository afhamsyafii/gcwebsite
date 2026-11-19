<?php

namespace App\Http\Requests\Knowledge;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    } // Explicit route Gates and the existing account middleware enforce access.

    protected function prepareForValidation(): void
    {
        if (! $this->filled('slug')) {
            $record = $this->route($this->isFaq() ? 'faq' : 'article');
            $this->merge(['slug' => $record?->slug ?: Str::slug((string) $this->input($this->isFaq() ? 'question' : 'title'))]);
        }
    }

    public function isFaq(): bool
    {
        return $this->routeIs('faq.admin.*');
    }

    public function rules(): array
    {
        $record = $this->route($this->isFaq() ? 'faq' : 'article');
        $rules = [
            'slug' => ['required', 'string', 'max:180', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', Rule::notIn(['search', 'category', 'media']), Rule::unique($this->isFaq() ? 'faqs' : 'knowledge_articles', 'slug')->ignore($record?->id)],
            'category_id' => ['required', 'integer', Rule::exists('knowledge_categories', 'id')],
            'keywords' => ['nullable', 'string', 'max:500'],
            'status' => ['required', Rule::in(['draft', 'published', 'scheduled', 'archived'])],
            'is_public' => ['required', 'boolean'], 'is_featured' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:100000'],
            'published_at' => ['nullable', 'date'],
            'article_ids' => ['nullable', 'array', 'max:20'],
            'article_ids.*' => ['integer', 'distinct', Rule::exists('knowledge_articles', 'id')->whereNull('deleted_at')],
            'seo' => ['prohibited'], '_version' => ['nullable', 'integer', 'min:1'],
            'restricted_documents' => ['sometimes', 'boolean'],
        ];

        return $rules + ($this->isFaq() ? [
            'question' => ['required', 'string', 'max:255'], 'answer' => ['required', 'string', 'max:50000'],
            'service_id' => ['nullable', 'integer', Rule::exists('services', 'id')],
            'documents' => ['nullable', 'array', 'max:5'], 'documents.*' => ['file', 'mimes:pdf,txt,jpg,jpeg,png,webp', 'extensions:pdf,txt,jpg,jpeg,png,webp', 'max:10240'],
        ] : [
            'title' => ['required', 'string', 'max:255'], 'excerpt' => ['required', 'string', 'max:1500'], 'content' => ['required', 'string', 'max:200000'],
            'is_technical' => ['required', 'boolean'], 'image_alt' => ['nullable', 'string', 'max:255'],
            'faq_ids' => ['nullable', 'array', 'max:30'], 'faq_ids.*' => ['integer', 'distinct', Rule::exists('faqs', 'id')->whereNull('deleted_at')],
            'featured_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:5120'],
            'documents' => ['nullable', 'array', 'max:5'], 'documents.*' => ['file', 'mimes:pdf,txt,jpg,jpeg,png,webp', 'extensions:pdf,txt,jpg,jpeg,png,webp', 'max:10240'],
        ]);
    }
}
