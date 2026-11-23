<x-admin-layout>
<x-admin.page-heading description="Configure and verify the existing reCAPTCHA integration.">
    <x-slot:title>Form Security: reCAPTCHA</x-slot:title>
</x-admin.page-heading>
@include('admin.forms.navigation')
<div class="card"><div class="card-body pt-4"><form method="post" action="{{ route('forms.security.update') }}">@csrf @method('PUT')<input type="hidden" name="_version" value="{{ old('_version',$settings['version']) }}">
<div class="mb-3"><label class="form-label" for="type">Supported version</label><select class="form-select" id="type" name="type"><option value="v2_checkbox">Google reCAPTCHA v2 Checkbox</option></select></div>
@foreach(['enabled'=>'Enable provider verification','public_forms'=>'Enforce on all public forms'] as $key=>$label)<input type="hidden" name="{{ $key }}" value="0"><div class="form-check mb-3"><input class="form-check-input" type="checkbox" value="1" id="{{ $key }}" name="{{ $key }}" @checked(old($key,$settings[$key]))><label class="form-check-label" for="{{ $key }}">{{ $label }}</label></div>@endforeach
<div class="mb-3"><label class="form-label" for="site_key">Public site key</label><input class="form-control" id="site_key" name="site_key" value="{{ old('site_key',$settings['site_key']) }}" maxlength="255"></div>
<div class="mb-3"><label class="form-label" for="secret_key">Secret key (blank keeps the current encrypted value)</label><input type="password" autocomplete="new-password" class="form-control" id="secret_key" name="secret_key" maxlength="1000"><div class="form-text">Secret: {{ $settings['has_secret']?'configured':'not configured' }}. It is never displayed.</div></div>
<div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="clear_secret" value="1" id="clear_secret"><label class="form-check-label" for="clear_secret">Clear the saved secret</label></div>
<div class="mb-3"><label class="form-label" for="hostnames">Approved hostnames (comma separated)</label><input class="form-control" id="hostnames" name="hostnames" value="{{ old('hostnames',implode(', ',$settings['hostnames'])) }}" required><div class="form-text">goldcheers.com.my and www.goldcheers.com.my only. Authentication pages are not affected.</div></div>
<p>A form marked “Require reCAPTCHA” cannot accept submissions when verification is unavailable, even if global provider verification is disabled.</p><button class="btn btn-primary">Save CAPTCHA settings</button>
</form></div></div>
<div class="card"><div class="card-body pt-4"><h2 class="h5">Verification test</h2>@if($settings['enabled'] && $settings['site_key'])<form method="post" action="{{ route('forms.security.test') }}">@csrf<div class="g-recaptcha mb-3" data-sitekey="{{ $settings['site_key'] }}"></div><button class="btn btn-outline-primary">Verify test challenge</button></form><script src="https://www.google.com/recaptcha/api.js" async defer></script>@else<p>Save valid keys and enable the provider before testing.</p>@endif<p class="form-text">Real provider testing is a staging/owner action. Development verification uses mocked provider responses.</p></div></div>
</x-admin-layout>
