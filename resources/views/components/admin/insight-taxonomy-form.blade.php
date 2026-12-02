<x-admin-layout>
    <x-admin.page-heading>
        <x-slot:title>{{ $record ? 'Edit' : 'Add' }} {{ $label }}</x-slot:title>
    </x-admin.page-heading>
    <x-admin.feedback/>
    <form class="admin-editor-form" method="POST" action="{{ $record ? route($base.'.update', $record) : route($base.'.store') }}">
        @csrf
        @if($record)
            @method('PUT')
            <input type="hidden" name="_version" value="{{ is_string(old('_version')) ? old('_version') : \App\Services\CmsPublishing::version($record) }}">
        @endif
        <x-admin.form-section :title="$label.' details'">
            <label class="form-label" for="name">{{ $label }} name</label>
            <input class="form-control" type="text" id="name" name="name" value="{{ is_string(old('name')) ? old('name') : $record?->name }}" maxlength="255" required
                @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
            <x-admin.field-error name="name" id="name"/>
        </x-admin.form-section>
        <div class="admin-form-actions">
            <button class="btn btn-primary" type="submit">Save</button>
            @can('insights.view')<a class="btn btn-outline-secondary" href="{{ route($base.'.index') }}">Cancel</a>@endcan
        </div>
    </form>
</x-admin-layout>
