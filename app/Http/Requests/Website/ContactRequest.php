<?php

namespace App\Http\Requests\Website;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class ContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $contact = $this->routeIs('contact.store');
        $rules = ['submission_token' => 'required|string|max:2048', 'full_name' => 'required|string|max:255', 'email' => 'required|email:rfc|max:254', 'phone' => 'required|string|max:20', 'message' => 'required|string|max:10000'];
        if ($contact) {
            $rules['subject'] = 'required|string|max:255';
        }

        return $rules;
    }

    protected function prepareForValidation(): void
    {
        $allowed = ['_token', 'submission_token', 'full_name', 'email', 'phone', 'message', 'g-recaptcha-response'];
        if ($this->routeIs('contact.store')) {
            $allowed[] = 'subject';
        }
        if (array_diff(array_keys($this->all()), $allowed) || $this->allFiles()) {
            $failure = ValidationException::withMessages(['form' => 'Unexpected submission fields. Reload the form and try again.']);
            throw $this->routeIs('contact.store') ? $failure->redirectTo($this->getRedirectUrl()) : $failure;
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->routeIs('contact.store') ? route('contact.index') : parent::getRedirectUrl();
    }
}
