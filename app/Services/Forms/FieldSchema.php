<?php

namespace App\Services\Forms;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FieldSchema
{
    public const TYPES = ['text', 'textarea', 'email', 'phone', 'number', 'date', 'time', 'select', 'radio', 'checkboxes', 'checkbox', 'file', 'url', 'hidden', 'heading', 'description', 'divider', 'consent'];

    public const DISPLAY = ['heading', 'description', 'divider'];

    public const FILE_TYPES = ['pdf', 'txt', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx'];

    public function definitions(array $fields): array
    {
        $data = Validator::make(['fields' => $fields], [
            'fields' => 'required|array|min:1|max:100',
            'fields.*' => 'array:key,type,label,placeholder,help,required,default,min_length,max_length,min,max,options,extensions,max_kb,message,condition',
            'fields.*.key' => ['required', 'string', 'regex:/^[a-z][a-z0-9_]{0,49}$/D', 'distinct'],
            'fields.*.type' => ['required', Rule::in(self::TYPES)],
            'fields.*.label' => 'required|string|max:255', 'fields.*.placeholder' => 'nullable|string|max:255',
            'fields.*.help' => 'nullable|string|max:1000', 'fields.*.required' => 'boolean',
            'fields.*.default' => 'nullable|string|max:2000',
            'fields.*.min_length' => 'nullable|integer|min:0|max:20000', 'fields.*.max_length' => 'nullable|integer|min:1|max:20000',
            'fields.*.min' => 'nullable|numeric', 'fields.*.max' => 'nullable|numeric',
            'fields.*.options' => 'nullable|array|max:100', 'fields.*.options.*' => 'required|string|max:255|distinct',
            'fields.*.extensions' => 'nullable|array|min:1', 'fields.*.extensions.*' => ['required', Rule::in(self::FILE_TYPES)],
            'fields.*.max_kb' => 'nullable|integer|min:1|max:10240',
            'fields.*.message' => 'nullable|string|max:255',
            'fields.*.condition' => 'nullable|array:key,value',
            'fields.*.condition.key' => 'required_with:fields.*.condition|string|max:50',
            'fields.*.condition.value' => 'required_with:fields.*.condition|string|max:255',
        ])->validate()['fields'];
        $previous = [];
        foreach ($data as $i => $field) {
            if (in_array($field['key'], ['_token', '_method', 'submission_token', 'g_recaptcha_response', 'values'], true)) {
                $this->invalid($i, 'This key is reserved.');
            }
            if (in_array($field['type'], ['select', 'radio', 'checkboxes']) && empty($field['options'])) {
                $this->invalid($i, 'Provide at least one option.');
            }
            if (isset($field['min_length'], $field['max_length']) && $field['min_length'] > $field['max_length']) {
                $this->invalid($i, 'Minimum length exceeds maximum.');
            }
            if (isset($field['min'], $field['max']) && $field['min'] > $field['max']) {
                $this->invalid($i, 'Minimum exceeds maximum.');
            }
            if (! empty($field['condition'])) {
                $dependency = $previous[$field['condition']['key']] ?? null;
                if (! $dependency || ! in_array($dependency['type'], ['select', 'radio', 'checkbox', 'consent', 'text', 'hidden'], true)) {
                    $this->invalid($i, 'Conditions must depend on an earlier scalar field.');
                }
            }
            $previous[$field['key']] = $field;
        }

        return $data;
    }

    private function invalid(int $i, string $message): never
    {
        throw ValidationException::withMessages(['fields' => 'Field '.($i + 1).': '.$message]);
    }

    public function values(array $fields, array $input): array
    {
        $keys = array_column($fields, 'key');
        if (array_diff(array_keys($input), $keys)) {
            throw ValidationException::withMessages(['values' => 'Unexpected form fields were submitted.']);
        }
        // Hidden defaults are always resolved by the server, including condition dependencies.
        foreach ($fields as $f) {
            if ($f['type'] === 'hidden') {
                $input[$f['key']] = $f['default'] ?? '';
            }
        }
        $rules = [];
        $messages = [];
        $labels = [];
        $active = [];
        foreach ($fields as $f) {
            $key = $f['key'];
            $type = $f['type'];
            $condition = $f['condition'] ?? null;
            $visible = ! $condition || (isset($active[$condition['key']]) && is_scalar($input[$condition['key']] ?? null) && (string) $input[$condition['key']] === $condition['value']);
            if (! $visible || in_array($type, self::DISPLAY, true)) {
                unset($input[$key]);

                continue;
            }
            $active[$key] = true;
            $rule = [! empty($f['required']) || $type === 'consent' ? 'required' : 'nullable'];
            $rule = array_merge($rule, match ($type) {
                'email' => ['string', 'email', 'max:254'],
                'number' => ['numeric'], 'date' => ['date_format:Y-m-d'], 'time' => ['date_format:H:i'],
                'url' => ['string', 'url:http,https', 'max:2048'],
                'select', 'radio' => ['string', Rule::in($f['options'])],
                'checkboxes' => ['array', 'max:100'],
                'checkbox' => ! empty($f['required']) ? ['accepted'] : ['boolean'], 'consent' => ['accepted'],
                'file' => ['file', 'mimes:'.implode(',', $f['extensions'] ?? ['pdf']), 'extensions:'.implode(',', $f['extensions'] ?? ['pdf']), 'max:'.($f['max_kb'] ?? 2048)],
                default => ['string', 'max:'.($f['max_length'] ?? 2000)],
            });
            if ($type === 'number') {
                foreach (['min', 'max'] as $bound) {
                    if (isset($f[$bound])) {
                        $rule[] = $bound.':'.$f[$bound];
                    }
                }
            } elseif (in_array($type, ['text', 'textarea', 'phone', 'hidden'], true) && isset($f['min_length'])) {
                $rule[] = 'min:'.$f['min_length'];
            }
            $rules[$key] = $rule;
            if ($type === 'checkboxes') {
                $rules[$key.'.*'] = ['string', 'distinct', Rule::in($f['options'])];
            }
            $labels[$key] = $f['label'];
            if (! empty($f['message'])) {
                foreach (['required', 'accepted', 'in', 'email', 'min', 'max', 'mimes', 'extensions'] as $name) {
                    $messages[$key.'.'.$name] = $f['message'];
                }
            }
        }

        return Validator::make($input, $rules, $messages, $labels)->validate();
    }
}
