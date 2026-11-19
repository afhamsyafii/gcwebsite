<?php

namespace App\Http\Requests\Forms;

use App\Services\Forms\FieldSchema;
use App\Services\Forms\FormAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SaveFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255', 'slug' => ['required', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'max:120', Rule::unique('forms', 'slug')->ignore($this->route('form')?->id)],
            'description' => 'nullable|string|max:4000', 'public_description' => 'nullable|string|max:4000',
            'status' => ['required', Rule::in(['draft', 'published'])], 'submit_button_text' => 'required|string|max:100',
            'success_message' => 'required|string|max:1000', 'redirect_url' => 'nullable|string|max:1000',
            'accepts_submissions' => 'required|boolean', 'requires_recaptcha' => 'required|boolean',
            'starts_at' => 'nullable|date', 'ends_at' => 'nullable|date|after:starts_at',
            'submission_limit' => 'nullable|integer|min:1|max:10000000',
            'retention_days' => 'nullable|integer|min:1|max:3650', 'retention_action' => ['required', Rule::in(['archive', 'anonymize'])],
            'field_definitions' => 'required|json|max:150000', '_version' => 'nullable|integer|min:1',
            'acknowledgment_message' => 'nullable|string|max:2000',
            'recipient_ids' => 'nullable|array|max:20', 'recipient_ids.*' => 'integer|distinct',
            'notification_subject' => 'required|string|max:200', 'notification_message' => 'required|string|max:2000',
            'acknowledgment_field' => 'nullable|string|max:50',
        ];
    }

    public function definition(): array
    {
        $data = $this->validated();
        $fields = json_decode($data['field_definitions'], true);
        if (! is_array($fields) || ! array_is_list($fields)) {
            throw ValidationException::withMessages(['field_definitions' => 'Provide a list of field definitions.']);
        }
        $fields = app(FieldSchema::class)->definitions($fields);
        if (! empty($data['redirect_url']) && (! preg_match('~^/(?!/)[A-Za-z0-9/_-]*$~D', $data['redirect_url']))) {
            throw ValidationException::withMessages(['redirect_url' => 'Use a local path beginning with one slash, without queries or fragments.']);
        }
        $approved = FormAccess::recipients($data['recipient_ids'] ?? [])->count();
        if ($approved !== count($data['recipient_ids'] ?? [])) {
            throw ValidationException::withMessages(['recipient_ids' => 'Recipients must be authorized form administrators.']);
        }
        if (! empty($data['acknowledgment_field']) && ! collect($fields)->contains(fn ($field) => $field['key'] === $data['acknowledgment_field'] && $field['type'] === 'email')) {
            throw ValidationException::withMessages(['acknowledgment_field' => 'Choose a defined email field.']);
        }
        $data['settings'] = array_intersect_key($data, array_flip(['recipient_ids', 'notification_subject', 'notification_message', 'acknowledgment_field', 'acknowledgment_message']));
        unset($data['field_definitions'], $data['recipient_ids'], $data['notification_subject'], $data['notification_message'], $data['acknowledgment_field'], $data['acknowledgment_message']);

        unset($data['_version']);

        return [$data, $fields];
    }
}
