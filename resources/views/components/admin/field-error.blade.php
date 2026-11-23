@props(['name', 'id'])

@error($name)
    <p class="admin-field-error" id="{{ $id }}-error">{{ $message }}</p>
@enderror
