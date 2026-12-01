@php($fieldValue = fn ($name) => is_scalar($value = old($name, $employee?->$name)) ? (string) $value : '')
<x-admin-layout>
    <x-admin.page-heading>
        <x-slot:title>{{ $employee ? 'Edit Employee' : 'Create Employee' }}</x-slot:title>
    </x-admin.page-heading>
    <x-admin.feedback />
    <form method="POST" class="admin-editor-form" enctype="multipart/form-data" action="{{ $employee ? route('employees.update', $employee) : route('employees.store') }}">
        @csrf
        @if($employee)
            @method('PUT')
            <input type="hidden" name="_version" value="{{ is_string($version = old('_version', \App\Services\Website\Administration::version($employee))) ? $version : '' }}">
        @endif
        <x-admin.form-section title="Employee details">
            <div class="row g-3">
                @foreach(['employee_name' => 'Name', 'employee_designation' => 'Designation', 'sort_order' => 'Display order'] as $name => $label)
                    <div class="col-md-6">
                        <label class="form-label" for="{{ $name }}">{{ $label }}</label>
                        <input class="form-control" id="{{ $name }}" name="{{ $name }}" value="{{ $fieldValue($name) }}"
                            @if($name === 'sort_order') type="number" min="0" max="10000" @else required maxlength="255" @endif
                            @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
                        <x-admin.field-error :name="$name" :id="$name" />
                    </div>
                @endforeach
                <div class="col-12">
                    <label class="form-label" for="bio">Short professional biography</label>
                    <textarea class="form-control" id="bio" name="bio" maxlength="1500" rows="4">{{ $fieldValue('bio') }}</textarea>
                    <x-admin.field-error name="bio" id="bio" />
                </div>
            </div>
        </x-admin.form-section>
        <x-admin.form-section title="Public profile and professional link"
            description="Publish only approved professional information. Hiding a profile removes it from About Us. Previously public image URLs and downloaded copies may remain accessible.">
            @foreach(['is_public' => 'Show this profile on About Us', 'is_leadership' => 'Place this profile in the leadership group', 'publish_linkedin' => 'Publish the approved LinkedIn profile link'] as $name => $label)
                <input type="hidden" name="{{ $name }}" value="0">
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" id="{{ $name }}" name="{{ $name }}" value="1" @checked(old($name, $employee?->$name))>
                    <label class="form-check-label" for="{{ $name }}">{{ $label }}</label>
                </div>
            @endforeach
            <div class="row g-3 mt-1">
                @foreach(['employee_linkedln' => 'LinkedIn profile URL', 'employee_twitter' => 'Historical X / Twitter URL', 'employee_instagram' => 'Historical Instagram URL', 'employee_facebook' => 'Historical Facebook URL'] as $name => $label)
                    <div class="col-md-6">
                        <label class="form-label" for="{{ $name }}">{{ $label }}</label>
                        <input class="form-control" id="{{ $name }}" name="{{ $name }}" value="{{ $fieldValue($name) }}" maxlength="2048"
                            @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
                        <x-admin.field-error :name="$name" :id="$name" />
                    </div>
                @endforeach
            </div>
            <p class="form-text mb-0 mt-2">Historical personal links are retained for administration. Only explicitly approved HTTPS LinkedIn profile links appear on About Us.</p>
        </x-admin.form-section>
        <x-admin.form-section title="Portrait">
            <x-admin.image-input id="file_path" name="file_path" label="Upload portrait" accept="image/jpeg,image/png,image/gif"
                help="Optional. Upload a JPEG, PNG or GIF within 2 MB. Public storage is used for all uploads. Choose a portrait approved for public use. A missing portrait uses a neutral silhouette."
                :current="\App\Support\PublicImages::availableUrl($employee?->file_path)" />
        </x-admin.form-section>
        <div class="admin-form-actions">
            <button type="submit" class="btn btn-primary">{{ $employee ? 'Save changes' : 'Create employee' }}</button>
            @can('employees.view')<a href="{{ route('employees.index') }}" class="btn btn-outline-secondary">Cancel</a>@endcan
        </div>
    </form>
</x-admin-layout>
