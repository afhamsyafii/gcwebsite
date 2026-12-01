<?php

namespace App\Http\Requests\Careers;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class SubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $allowed = ['_token', 'submission_token', 'consent', 'full_name', 'email', 'phone', 'address', 'start_date', 'resume_path', 'additional_doc_path', 'other', 'g-recaptcha-response'];
        if (array_diff(array_keys($this->all()), $allowed) || $this->file('g-recaptcha-response') !== null) {
            throw ValidationException::withMessages(['form' => 'Unexpected application fields. Reload the form and try again.']);
        }
    }

    public function rules(): array
    {
        return ['submission_token' => 'required|string|size:64', 'consent' => 'accepted', 'full_name' => 'required|string|max:255', 'email' => 'required|email:rfc|max:254', 'phone' => 'required|string|max:50', 'address' => 'required|string|max:3000', 'start_date' => 'nullable|date_format:Y-m-d', 'other' => 'nullable|string|max:5000', 'resume_path' => 'required|file|mimes:pdf,doc,docx|extensions:pdf,doc,docx|max:2048', 'additional_doc_path' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|extensions:pdf,doc,docx,jpg,jpeg,png|max:2048'];
    }
}
