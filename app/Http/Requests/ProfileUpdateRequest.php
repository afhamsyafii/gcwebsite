<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'remove_photo' => ['sometimes', 'boolean'],
            'role_ids' => ['prohibited'], 'suspended_at' => ['prohibited'], 'pending_email' => ['prohibited'], 'pending_email_expires_at' => ['prohibited'], 'last_login_at' => ['prohibited'],
            'profile_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'extensions:jpg,jpeg,png,gif,webp', 'max:2048'],
            'is_admin' => ['prohibited'],
            'auth_version' => ['prohibited'],
            'roles' => ['prohibited'], 'permissions' => ['prohibited'], 'is_active' => ['prohibited'], 'rbac_managed' => ['prohibited'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
        ];
    }
}
