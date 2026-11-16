

<x-admin-layout>
<main id="main" class="main">
    <div class="pagetitle mb-3">
        <h1>Company Profile</h1>
    </div><!-- End Page Title -->

    <section class="section">
        <div class="row">
            @php
                $company ??= (object) [
                    'company_name' => '',
                    'brand_name' => '',
                    'logo_path' => '',
                    'favicon_path' => '',
                    'meta_description' => '',
                    'meta_keywords' => '',
                    'email' => '',
                    'phone' => '',
                    'address' => '',
                    'map_embed' => '',
                    'facebook' => '',
                    'tiktok' => '',
                    'instagram' => '',
                    'youtube' => '',
                    'operating_hour' => '',
                ];
            @endphp

            {{-- Column 1 --}}
            <div class="col-md-6">

                @if ($errors->any())
                    <div class="alert alert-danger mb-3">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if (session('success'))
                    <div class="alert alert-success mb-3">{{ session('success') }}</div>
                @endif

                <form action="{{ route('company_setting.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    {{-- General Info --}}
                    <div class="card mb-3 shadow-sm">
                        <h5 class="card-title p-3">General Information</h5>
                        <div class="card-body p-3 row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Company Name</label>
                                <input type="text" name="company_name" class="form-control form-control-sm"
                                       value="{{ old('company_name', $company->company_name) }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Brand Name</label>
                                <input type="text" name="brand_name" class="form-control form-control-sm"
                                       value="{{ old('brand_name', $company->brand_name) }}">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control form-control-sm"
                                       value="{{ old('email', $company->email) }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone</label>
                                <input type="text" name="phone" class="form-control form-control-sm"
                                       value="{{ old('phone', $company->phone) }}">
                            </div>

                            <div class="col-12">
                                <label class="form-label">Address</label>
                                <textarea name="address" class="form-control form-control-sm" rows="2">{{ old('address', $company->address) }}</textarea>
                            </div>

                            <div class="col-12">
                                <label class="form-label">Operating Hours</label>
                                <input type="text" name="operating_hour" class="form-control form-control-sm"
                                       value="{{ old('operating_hour', $company->operating_hour) }}">
                            </div>
                        </div>
                    </div>

                    {{-- SEO --}}
                    <div class="card mb-3 shadow-sm">
                        <h5 class="card-title p-3">SEO Settings</h5>
                        <div class="card-body p-3 row g-3">
                            <div class="col-12">
                                <label class="form-label">Meta Description</label>
                                <textarea name="meta_description" class="form-control form-control-sm" rows="2">{{ old('meta_description', $company->meta_description) }}</textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Meta Keywords</label>
                                <textarea name="meta_keywords" class="form-control form-control-sm" rows="2">{{ old('meta_keywords', $company->meta_keywords) }}</textarea>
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
                                        <label class="form-label">Logo</label>
                                        <input type="file" name="logo_path" class="form-control form-control-sm" accept="image/*">
                                    </div>
                                    @if($company->logo_path)
                                        <img src="{{ asset('storage/' . $company->logo_path) }}" alt="Logo" height="50" class="border rounded mt-3">
                                    @endif
                                </div>
                                
                            </div>
                            <div class="col-md-6 d-flex align-items-center gap-3">
                                <div class="column">
                                    <div class="flex-grow-1">
                                        <label class="form-label">Favicon</label>
                                        <input type="file" name="favicon_path" class="form-control form-control-sm" accept="image/*">
                                    </div>
                                    @if($company->favicon_path)
                                        <img src="{{ asset('storage/' . $company->favicon_path) }}" alt="Favicon" height="50" class="border rounded mt-3">
                                    @endif
                                </div>
                                
                            </div>
                        </div>
                    </div>

                {{-- Map Embed --}}
                <div class="card mb-3 shadow-sm">
                    <h5 class="card-title p-3">Map Embed</h5>
                    <div class="card-body p-3">
                        <textarea name="map_embed" class="form-control form-control-sm" rows="3">{{ old('map_embed', $company->map_embed) }}</textarea>
                    </div>
                </div>

                {{-- Social --}}
                <div class="card mb-3 shadow-sm">
                    <h5 class="card-title p-3">Social Media</h5>
                    <div class="card-body p-3 row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Facebook</label>
                            <input type="url" name="facebook" class="form-control form-control-sm"
                                   value="{{ old('facebook', $company->facebook) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Instagram</label>
                            <input type="url" name="instagram" class="form-control form-control-sm"
                                   value="{{ old('instagram', $company->instagram) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">TikTok</label>
                            <input type="url" name="tiktok" class="form-control form-control-sm"
                                   value="{{ old('tiktok', $company->tiktok) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">YouTube</label>
                            <input type="url" name="youtube" class="form-control form-control-sm"
                                   value="{{ old('youtube', $company->youtube) }}">
                        </div>
                    </div>
                </div>

                {{-- Submit --}}
                <div class="d-flex justify-content-start mb-4">
                    <button type="submit" class="btn btn-primary btn-md px-4">Save</button>
                </div>

                </form>

            </div>
        </div>
    </section>
</main>
<x-image-preview></x-image-preview>
</x-admin-layout>
