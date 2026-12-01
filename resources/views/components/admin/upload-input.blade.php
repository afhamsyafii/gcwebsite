@props(['id', 'name', 'policy', 'errorName' => null, 'required' => false, 'disabled' => false, 'multiple' => false, 'preview' => false])

@php
    $upload = \App\Support\AdminUploadPolicy::get($policy);
    $errorName ??= $name;
    $invalid = $errors->has($errorName);
@endphp
<input type="file" id="{{ $id }}" name="{{ $name }}" accept="{{ $upload['accept'] }}"
    aria-describedby="{{ $id }}-help{{ $invalid ? ' '.$id.'-error' : '' }}"
    @if($invalid) aria-invalid="true" @endif
    @if($preview) data-admin-image-preview="{{ $id }}-preview" @endif
    @disabled($disabled) @required($required) @if($multiple) multiple @endif
    {{ $attributes->class(['form-control']) }}>
<p class="form-text mb-2" id="{{ $id }}-help">{{ $upload['hint'] }}</p>
<x-admin.field-error :name="$errorName" :id="$id"/>
