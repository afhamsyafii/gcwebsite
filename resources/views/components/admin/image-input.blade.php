@props(['id', 'name', 'label', 'policy', 'current' => null, 'errorName' => null, 'required' => false, 'disabled' => false])

<div class="admin-image-input">
    <label class="form-label" for="{{ $id }}">{{ $label }}</label>
    <x-admin.upload-input :id="$id" :name="$name" :policy="$policy" :error-name="$errorName"
        :required="$required" :disabled="$disabled" :preview="true"/>
    <img class="admin-file-preview mt-2" id="{{ $id }}-preview"
        @if($current) src="{{ $current }}" alt="{{ $label }}" @else hidden alt="{{ $label }} preview" @endif>
</div>
