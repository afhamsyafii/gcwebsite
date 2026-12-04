@props(['name', 'label', 'id' => null, 'type' => 'text', 'hint' => null])

@php
    $id ??= $name;
    $messages = $errors->get($name);
    $description = implode(' ', array_filter([$hint ? $id.'-hint' : null, $messages ? $id.'-error' : null]));
@endphp

<div class="auth-field">
    <label for="{{ $id }}">{{ $label }}</label>
    <div @class(['auth-input-wrap', 'auth-input-wrap--password' => $type === 'password'])>
        <input {{ $attributes->class('auth-input') }} type="{{ $type }}" name="{{ $name }}" id="{{ $id }}"
            @if ($description) aria-describedby="{{ $description }}" @endif
            @if ($messages) aria-invalid="true" @endif>
        @if ($type === 'password')
            <button type="button" class="auth-password-toggle" data-password-toggle hidden
                aria-controls="{{ $id }}" aria-label="{{ __('Show :field', ['field' => \Illuminate\Support\Str::lower($label)]) }}"
                aria-pressed="false">
                <i class="bi bi-eye" aria-hidden="true"></i>
            </button>
        @endif
    </div>
    @if ($hint)
        <p class="auth-hint" id="{{ $id }}-hint">{{ $hint }}</p>
    @endif
    @if ($messages)
        <ul class="auth-field-errors" id="{{ $id }}-error" role="alert">
            @foreach ($messages as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    @endif
</div>
