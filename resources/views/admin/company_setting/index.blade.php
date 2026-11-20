@php
    // A validation redirect must retain the version associated with the submitted fields.
    $previousVersion = old('_version');
    $formVersion = session()->hasOldInput()
        ? (is_string($previousVersion) && preg_match('/^(?:new|[a-f0-9]{64})$/D', $previousVersion) ? $previousVersion : '')
        : \App\Services\Branding\CompanyProfile::version($company);
    $canUpdate = Gate::allows('settings.update');
@endphp

<x-admin-layout>
    <x-admin.page-heading description="Manage company details, website information and approved branding assets.">
        <x-slot:title>Company Profile & Branding</x-slot:title>
    </x-admin.page-heading>
    <x-admin.feedback/>
    @unless($canUpdate)
        <div class="alert alert-info">Your current role can view these settings. Company settings changes require update permission.</div>
    @endunless

    <form action="{{ route('company_setting.update') }}" method="POST" enctype="multipart/form-data" data-company-profile>
        @csrf
        <input type="hidden" name="_version" value="{{ $formVersion }}">
        <div class="row g-3">
            <div class="col-xl-6 d-grid gap-3 align-content-start">
                <x-admin.form-section title="Company details">
                    <div class="row g-3">
                        @foreach(['company_name' => ['Company Name', 'text'], 'brand_name' => ['Brand Name', 'text'], 'email' => ['Email', 'email'], 'phone' => ['Phone', 'tel'], 'operating_hour' => ['Operating Hours', 'text']] as $field => [$label, $type])
                            <div class="{{ $field === 'operating_hour' ? 'col-12' : 'col-sm-6' }}">
                                <label @class(['form-label', 'is-required' => $field === 'company_name']) for="company-{{ $field }}">{{ $label }}</label>
                                <input type="{{ $type }}" id="company-{{ $field }}" name="{{ $field }}" class="form-control"
                                    value="{{ old($field, $company?->$field) }}" @required($field === 'company_name') @readonly(!$canUpdate)
                                    @error($field) aria-invalid="true" aria-describedby="company-{{ $field }}-error" @enderror>
                                <x-admin.field-error :name="$field" :id="'company-'.$field"/>
                            </div>
                        @endforeach
                        <div class="col-12">
                            <label class="form-label" for="company-address">Address</label>
                            <textarea id="company-address" name="address" class="form-control" rows="2" @readonly(!$canUpdate)
                                @error('address') aria-invalid="true" aria-describedby="company-address-error" @enderror>{{ old('address', $company?->address) }}</textarea>
                            <x-admin.field-error name="address" id="company-address"/>
                        </div>
                    </div>
                </x-admin.form-section>
                <x-admin.form-section title="Website information">
                    @foreach(['meta_description' => 'Meta Description', 'meta_keywords' => 'Meta Keywords', 'map_embed' => 'Map Embed'] as $field => $label)
                        <div @class(['mb-3' => !$loop->last])>
                            <label class="form-label" for="company-{{ $field }}">{{ $label }}</label>
                            <textarea id="company-{{ $field }}" name="{{ $field }}" class="form-control" rows="2" @readonly(!$canUpdate)
                                @error($field) aria-invalid="true" aria-describedby="company-{{ $field }}-error" @enderror>{{ old($field, $company?->$field) }}</textarea>
                            <x-admin.field-error :name="$field" :id="'company-'.$field"/>
                        </div>
                    @endforeach
                </x-admin.form-section>
            </div>

            <div class="col-xl-6 d-grid gap-3 align-content-start">
                <x-admin.form-section title="Brand assets" description="Choose new files only when replacing the current logo or favicon.">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <x-admin.image-input id="company-logo_path" name="logo_path" label="Logo" accept=".jpg,.jpeg,.png,.gif"
                                :disabled="!$canUpdate" :current="\App\Support\PublicImages::path($company?->logo_path) ? \App\Support\PublicImages::url($company->logo_path) : null"
                                help="JPEG, PNG or GIF. Maximum 2 MB, 6,000 pixels per side and 20 million pixels."/>
                        </div>
                        <div class="col-sm-6">
                            <x-admin.image-input id="company-favicon_path" name="favicon_path" label="Favicon" accept=".ico,.png,.jpg,.gif"
                                :disabled="!$canUpdate" :current="\App\Support\PublicImages::path($company?->favicon_path) ? \App\Support\PublicImages::url($company->favicon_path) : null"
                                help="PNG, JPG, GIF or standard ICO, up to 1 MB. ICO accepts PNG-backed or uncompressed Windows DIB entries up to 256×256."/>
                        </div>
                    </div>
                </x-admin.form-section>
                <x-admin.form-section title="Social profiles">
                    <div class="row g-3">
                        @foreach(['facebook' => 'Facebook', 'instagram' => 'Instagram', 'tiktok' => 'TikTok', 'youtube' => 'YouTube'] as $field => $label)
                            <div class="col-sm-6">
                                <label class="form-label" for="company-{{ $field }}">{{ $label }}</label>
                                <input type="url" id="company-{{ $field }}" name="{{ $field }}" class="form-control" value="{{ old($field, $company?->$field) }}" @readonly(!$canUpdate)
                                    @error($field) aria-invalid="true" aria-describedby="company-{{ $field }}-error" @enderror>
                                <x-admin.field-error :name="$field" :id="'company-'.$field"/>
                            </div>
                        @endforeach
                    </div>
                </x-admin.form-section>
            </div>
        </div>

        @if($canUpdate)
            <div class="admin-form-actions justify-content-end">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1" aria-hidden="true"></i>Save</button>
            </div>
        @endif
    </form>
</x-admin-layout>
