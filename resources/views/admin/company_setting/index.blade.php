

<x-admin-layout>
<main id="main" class="main">
    <div class="pagetitle mb-3">
        <h1>Company Profile</h1>
    </div><!-- End Page Title -->

    <section class="section">
        <form action="{{ route('company_setting.update') }}" method="POST" enctype="multipart/form-data" data-company-profile>
        @csrf
        @php
            // Old field values must retain their original version after validation redirects.
            // Invalid/missing old versions require a reload, never a silent rebase.
            $previousVersion = old('_version');
            $formVersion = session()->hasOldInput()
                ? (is_string($previousVersion) && preg_match('/^(?:new|[a-f0-9]{64})$/D', $previousVersion) ? $previousVersion : '')
                : \App\Services\Branding\CompanyProfile::version($company);
        @endphp
        <input type="hidden" name="_version" value="{{ $formVersion }}">
        <div class="row">
            @php
                $company ??= new \App\Models\CompanyDetails;
            @endphp

            {{-- Column 1 --}}
            <div class="col-md-6">

                @if ($errors->any())
                    <div class="alert alert-danger mb-3" role="alert">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if (session('success'))
                    <div class="alert alert-success mb-3" role="status">{{ session('success') }}</div>
                @endif




                    {{-- General Info --}}
                    <div class="card mb-3 shadow-sm">
                        <h5 class="card-title p-3">General Information</h5>
                        <div class="card-body p-3 row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="company-company_name">Company Name</label>
                                <input type="text" id="company-company_name" name="company_name" class="form-control form-control-sm"
                                       value="{{ old('company_name', $company->company_name) }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="company-brand_name">Brand Name</label>
                                <input type="text" id="company-brand_name" name="brand_name" class="form-control form-control-sm"
                                       value="{{ old('brand_name', $company->brand_name) }}">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="company-email">Email</label>
                                <input type="email" id="company-email" name="email" class="form-control form-control-sm"
                                       value="{{ old('email', $company->email) }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="company-phone">Phone</label>
                                <input type="text" id="company-phone" name="phone" class="form-control form-control-sm"
                                       value="{{ old('phone', $company->phone) }}">
                            </div>

                            <div class="col-12">
                                <label class="form-label" for="company-address">Address</label>
                                <textarea id="company-address" name="address" class="form-control form-control-sm" rows="2">{{ old('address', $company->address) }}</textarea>
                            </div>

                            <div class="col-12">
                                <label class="form-label" for="company-operating_hour">Operating Hours</label>
                                <input type="text" id="company-operating_hour" name="operating_hour" class="form-control form-control-sm"
                                       value="{{ old('operating_hour', $company->operating_hour) }}">
                            </div>
                        </div>
                    </div>

                    {{-- SEO --}}
                    <div class="card mb-3 shadow-sm">
                        <h5 class="card-title p-3">SEO Settings</h5>
                        <div class="card-body p-3 row g-3">
                            <div class="col-12">
                                <label class="form-label" for="company-meta_description">Meta Description</label>
                                <textarea id="company-meta_description" name="meta_description" class="form-control form-control-sm" rows="2">{{ old('meta_description', $company->meta_description) }}</textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="company-meta_keywords">Meta Keywords</label>
                                <textarea id="company-meta_keywords" name="meta_keywords" class="form-control form-control-sm" rows="2">{{ old('meta_keywords', $company->meta_keywords) }}</textarea>
                            </div>
                        </div>
                    </div>

            </div>

            {{-- Column 2 --}}
            <div class="col-md-6">

                {{-- Logo & Favicon --}}
                    <div class="card mb-3 shadow-sm">
                        <h5 class="card-title p-3">Brand Assets</h5>
                        <div class="card-body p-3 row g-3 align-items-center">
                            <div class="col-md-6 d-flex align-items-center gap-3">
                                <div class="column">
                                    <div class="flex-grow-1">
                                        <label class="form-label" for="company-logo_path">Logo</label>
                                        <input type="file" id="company-logo_path" name="logo_path" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.gif">
                                    </div>
                                    <p class="small mt-2">JPEG, PNG or GIF; maximum 2 MB, 6,000 pixels per side and 20 million pixels. Leave empty to retain the current logo.</p>
                                    @if($logo = \App\Support\PublicImages::path($company->logo_path))
                                        <img src="{{ \App\Support\PublicImages::url($logo) }}" alt="Logo" height="50" class="border rounded mt-3">
                                    @endif
                                </div>

                            </div>
                            <div class="col-md-6 d-flex align-items-center gap-3">
                                <div class="column">
                                    <div class="flex-grow-1">
                                        <label class="form-label" for="company-favicon_path">Favicon</label>
                                        <input type="file" id="company-favicon_path" name="favicon_path" class="form-control form-control-sm" accept=".ico,.png,.jpg,.gif">
                                    </div>
                                    <p class="small mt-2">PNG, JPG, GIF or standard ICO; maximum 1 MB. ICO supports PNG-backed or uncompressed Windows DIB entries up to 256×256. Leave empty to retain the current favicon.</p>
                                    @if($favicon = \App\Support\PublicImages::path($company->favicon_path))
                                        <img src="{{ \App\Support\PublicImages::url($favicon) }}" alt="Favicon" height="50" class="border rounded mt-3">
                                    @endif
                                </div>

                            </div>
                        </div>
                    </div>

                {{-- Map Embed --}}
                <div class="card mb-3 shadow-sm">
                    <h5 class="card-title p-3"><label for="company-map_embed">Map Embed</label></h5>
                    <div class="card-body p-3">
                        <textarea id="company-map_embed" name="map_embed" class="form-control form-control-sm" rows="3">{{ old('map_embed', $company->map_embed) }}</textarea>
                    </div>
                </div>

                {{-- Social --}}
                <div class="card mb-3 shadow-sm">
                    <h5 class="card-title p-3">Social Media</h5>
                    <div class="card-body p-3 row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="company-facebook">Facebook</label>
                            <input type="url" id="company-facebook" name="facebook" class="form-control form-control-sm"
                                   value="{{ old('facebook', $company->facebook) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="company-instagram">Instagram</label>
                            <input type="url" id="company-instagram" name="instagram" class="form-control form-control-sm"
                                   value="{{ old('instagram', $company->instagram) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="company-tiktok">TikTok</label>
                            <input type="url" id="company-tiktok" name="tiktok" class="form-control form-control-sm"
                                   value="{{ old('tiktok', $company->tiktok) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="company-youtube">YouTube</label>
                            <input type="url" id="company-youtube" name="youtube" class="form-control form-control-sm"
                                   value="{{ old('youtube', $company->youtube) }}">
                        </div>
                    </div>
                </div>

                {{-- Submit --}}
                <div class="d-flex justify-content-start mb-4">
                    @can('settings.update')<button type="submit" class="btn btn-primary btn-md px-4">Save</button>@endcan
                </div>



            </div>
        </div>
        </form>
    </section>
</main>
<x-image-preview></x-image-preview>
</x-admin-layout>
