@php
    $type = $field['type'] ?? 'text';
    $name = $field['name'];
    $required = $field['required'] ?? false;
    $value = old($name);
    $value = is_string($value) ? $value : '';
    $errorId = $errors->has($name) ? $name.'-error' : null;
    $helpId = isset($field['help']) ? $name.'-help' : null;
    $describedBy = implode(' ', array_filter([$helpId, $errorId]));
@endphp
<div class="career-field">
    <label for="{{ $name }}">{{ $field['label'] }}{{ $required ? ' *' : '' }}</label>
    @switch($type)
        @case('textarea')
            <textarea id="{{ $name }}" name="{{ $name }}" rows="{{ $field['rows'] }}" maxlength="{{ $field['maxlength'] }}"
                @if($required) required @endif
                @if(isset($field['autocomplete'])) autocomplete="{{ $field['autocomplete'] }}" @endif
                @if($errorId) aria-invalid="true" @endif
                @if($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif>{{ $value }}</textarea>
            @break
        @case('file')
            <div class="career-upload">
                <input id="{{ $name }}" name="{{ $name }}" type="file" accept="{{ $field['accept'] }}" data-career-file
                    @if($required) required @endif
                    @if($errorId) aria-invalid="true" @endif
                    aria-describedby="{{ $describedBy }}">
                <p id="{{ $helpId }}" class="career-field-help">{{ $field['help'] }}</p>
                <p class="career-file-name" data-career-filename hidden></p>
            </div>
            @break
        @default
            <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $value }}"
                @if($required) required @endif
                @if(isset($field['maxlength'])) maxlength="{{ $field['maxlength'] }}" @endif
                @if(isset($field['autocomplete'])) autocomplete="{{ $field['autocomplete'] }}" @endif
                @if($errorId) aria-invalid="true" @endif
                @if($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif>
    @endswitch
    @error($name)<p class="career-field-error" id="{{ $errorId }}">{{ $message }}</p>@enderror
</div>
