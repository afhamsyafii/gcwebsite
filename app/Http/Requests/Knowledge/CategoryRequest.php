<?php

namespace App\Http\Requests\Knowledge;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('slug')) {
            $this->merge(['slug' => Str::slug((string) $this->input('name'))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:180', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', Rule::unique('knowledge_categories', 'slug')->ignore($this->route('category')?->id)],
            'description' => ['nullable', 'string', 'max:1500'], 'parent_id' => ['nullable', 'integer', Rule::exists('knowledge_categories', 'id')],
            'icon' => ['nullable', 'regex:/^(?:fas|far|fab) fa-[a-z0-9-]+$/D', 'max:80'],
            'is_visible' => ['required', 'boolean'], 'sort_order' => ['required', 'integer', 'min:0', 'max:100000'],
            'featured_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'seo' => ['nullable', 'array:title,description'], 'seo.title' => ['nullable', 'string', 'max:200'], 'seo.description' => ['nullable', 'string', 'max:500'],
        ];
    }
}
