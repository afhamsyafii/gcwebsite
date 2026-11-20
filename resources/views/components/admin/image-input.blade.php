@props(['id', 'name', 'label', 'current' => null, 'accept' => null, 'help' => null, 'disabled' => false])

<div class="admin-image-input">
    <label class="form-label" for="{{ $id }}">{{ $label }}</label>
    <input type="file" id="{{ $id }}" name="{{ $name }}" class="form-control" data-admin-image-preview="{{ $id }}-preview"
        @if($accept) accept="{{ $accept }}" @endif @disabled($disabled)
        @if($help || $errors->has($name)) aria-describedby="{{ trim(($help ? $id.'-help' : '').' '.($errors->has($name) ? $id.'-error' : '')) }}" @endif
        @error($name) aria-invalid="true" @enderror>
    @if($help)<p class="form-text mb-2" id="{{ $id }}-help">{{ $help }}</p>@endif
    <x-admin.field-error :name="$name" :id="$id"/>
    <img class="admin-file-preview mt-2" id="{{ $id }}-preview"
        @if($current) src="{{ $current }}" alt="{{ $label }}" @else hidden alt="{{ $label }} preview" @endif>
</div>
