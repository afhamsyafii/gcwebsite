@props(['module', 'singular', 'nameField', 'record' => null, 'employee' => false])

<x-admin-layout>
    <x-admin.page-heading>
        <x-slot:title>{{ $record ? 'Edit' : 'Create' }} {{ ucfirst($singular) }}</x-slot:title>
    </x-admin.page-heading>
    <x-admin.feedback/>

    <form class="admin-editor-form" method="POST" enctype="multipart/form-data"
          action="{{ $record ? route($module.'.update', $record) : route($module.'.store') }}">
        @csrf
        @if($record)
            @method('PUT')
            <input type="hidden" name="_version" value="{{ \App\Services\Website\Administration::version($record) }}">
        @endif

        <x-admin.form-section :title="ucfirst($singular).' details'">
            <div class="row g-3">
                <div class="{{ $employee ? 'col-md-6' : 'col-12' }}">
                    <label class="form-label" for="{{ $nameField }}">Name <span aria-hidden="true">*</span></label>
                    <input class="form-control" id="{{ $nameField }}" name="{{ $nameField }}" maxlength="255" value="{{ old($nameField, $record?->$nameField) }}" required
                        @error($nameField) aria-invalid="true" aria-describedby="{{ $nameField }}-error" @enderror>
                    <x-admin.field-error :name="$nameField" :id="$nameField"/>
                </div>
                @if($employee)
                    @foreach(['employee_designation' => 'Designation', 'sort_order' => 'Display order'] as $field => $label)
                        <div class="col-md-6">
                            <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                            <input class="form-control" id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $record?->$field) }}" @required($field === 'employee_designation')
                                @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                            <x-admin.field-error :name="$field" :id="$field"/>
                        </div>
                    @endforeach
                @endif
            </div>
        </x-admin.form-section>

        @if($employee)
            <x-admin.form-section title="Social profiles">
                <div class="row g-3">
                    @foreach(['employee_twitter' => 'X / Twitter', 'employee_instagram' => 'Instagram', 'employee_facebook' => 'Facebook', 'employee_linkedln' => 'LinkedIn'] as $field => $label)
                        <div class="col-md-6">
                            <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                            <input class="form-control" id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $record?->$field) }}"
                                @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                            <x-admin.field-error :name="$field" :id="$field"/>
                        </div>
                    @endforeach
                </div>
            </x-admin.form-section>
        @endif

        <x-admin.form-section title="Image">
            <x-admin.image-input id="file_path" name="file_path" label="Upload image"
                policy="organisation-logo" :required="! $record"
                :current="\App\Services\Website\OrganisationLogoFiles::url($record?->file_path)"/>
        </x-admin.form-section>

        <div class="admin-form-actions mt-0">
            <button type="submit" class="btn btn-primary">{{ $record ? 'Save changes' : 'Create '. $singular }}</button>
            @can($module.'.view')<a href="{{ route($module.'.index') }}" class="btn btn-outline-secondary">Cancel</a>@endcan
        </div>
    </form>
</x-admin-layout>
