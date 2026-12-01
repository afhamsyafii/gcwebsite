<x-admin-layout>
<x-admin.page-heading>
    <x-slot:title>Global SEO Settings</x-slot:title>
</x-admin.page-heading>
    @include('admin.seo.feedback')
    <div class="card"><div class="card-body pt-4">
    <form method="post" action="{{ route('seo.settings.update') }}">@csrf @method('PUT')
        <input type="hidden" name="_version" value="{{ old('_version', $version) }}">
        <fieldset @disabled(!auth()->user()->can('settings.update'))>
        @foreach(['site_name'=>'Website name','default_title'=>'Default SEO title','default_description'=>'Default meta description','canonical_domain'=>'Canonical website domain','default_image'=>'Default social sharing image','organization_name'=>'Organization name','organization_logo'=>'Organization logo','google_verification'=>'Google verification value','bing_verification'=>'Bing verification value'] as $field=>$label)
        <div class="mb-3"><label class="form-label" for="{{ $field }}">{{ $label }}</label>
            @if($field==='default_description')<textarea class="form-control" id="{{ $field }}" name="{{ $field }}" rows="3" maxlength="500" required>{{ old($field, $values[$field]) }}</textarea>
            @else<input class="form-control" id="{{ $field }}" name="{{ $field }}" @if($field === 'default_image') aria-describedby="social-image-help" @endif value="{{ old($field, $values[$field]) }}" @readonly($field==='canonical_domain') @required(in_array($field,['site_name','default_title','organization_name','canonical_domain'])) maxlength="{{ in_array($field,['default_image','organization_logo']) ? 2048 : 255 }}">@endif
        @if($field === 'default_image')<p class="form-text" id="social-image-help">Enter the URL of an existing public image. Recommended 1200 × 630 px (1.91:1).</p>@endif
        </div>
        @endforeach
        <p class="form-text">Image URLs must point to existing public JPG, PNG, WebP, GIF or AVIF files under https://goldcheers.com.my/img/ or /storage/. Use the existing media workflow; private uploaded pages are excluded.</p>
        <div class="mb-3"><label class="form-label" for="social_profiles">Social media profiles (one HTTPS URL per line)</label><textarea class="form-control" id="social_profiles" name="social_profiles" rows="4" maxlength="8000">{{ old('social_profiles', implode("\n", $values['social_profiles'])) }}</textarea></div>
        @foreach(['indexable'=>'Allow search engine indexing','follow'=>'Allow following links','sitemap_enabled'=>'Enable sitemap'] as $field=>$label)
        <input type="hidden" name="{{ $field }}" value="0"><div class="form-check mb-3"><input class="form-check-input" id="{{ $field }}" name="{{ $field }}" type="checkbox" value="1" @checked(old($field, $values[$field]))><label class="form-check-label" for="{{ $field }}">{{ $label }}</label></div>
        @endforeach
        <div class="mb-3"><label class="form-label" for="sitemap_size">Maximum URLs per sitemap file</label><input class="form-control" type="number" min="1" max="5000" id="sitemap_size" name="sitemap_size" value="{{ old('sitemap_size', $values['sitemap_size']) }}" required></div>
        <p>Indexing controls guide search engines; they do not replace access controls. Saving settings does not submit a sitemap or request indexing.</p>
        @can('settings.update')<button class="btn btn-primary">Save global SEO</button>@endcan
        </fieldset>
        <a class="btn btn-secondary mt-3" href="{{ route('seo.index') }}">Back to SEO Management</a>
    </form>
    </div></div>

</x-admin-layout>
