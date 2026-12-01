<x-admin-layout>
    <x-admin.page-heading description="Administration / Security / reCAPTCHA">
        <x-slot:title>Website Form Security</x-slot:title>
    </x-admin.page-heading>
    @include('admin.forms.navigation')
    @php
        $scopes = [
            'contact' => ['Contact Us', 'Corporate business enquiries'],
            'service_quote' => ['Service quotations', 'Service-specific quotation requests'],
            'career_application' => ['Careers applications', 'Recruitment submissions'],
            'custom_forms' => ['Custom Forms', 'Standalone and embedded forms'],
            'knowledge_feedback' => ['Knowledge Center feedback', 'Article feedback submissions'],
            'faq_feedback' => ['FAQ feedback', 'Frequently asked question feedback'],
            'login' => ['Login', 'Staff authentication'],
            'forgot_password' => ['Forgot password', 'Password recovery email requests'],
            'reset_password' => ['Reset password', 'Password replacement'],
            'staff_invitation' => ['Staff invitations', 'New staff account activation'],
        ];
        $selected = old('protected_scopes', $settings['protected_scopes']);
        $selected = is_array($selected) ? $selected : $settings['protected_scopes'];
    @endphp
    <div class="card">
        <div class="card-body pt-4">
            <form method="post" action="{{ route('forms.security.update') }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="_version" value="{{ $settings['version'] }}">
                <div class="border-bottom pb-3 mb-3">
                    <div class="d-flex justify-content-between align-items-center gap-3">
                        <div><label class="fw-semibold" for="enabled">Enable reCAPTCHA</label><p class="text-muted small mb-0">Master provider configuration</p></div>
                        <div class="form-check form-switch m-0">
                            <input type="hidden" name="enabled" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" value="1" id="enabled" name="enabled" @checked(old('enabled', $settings['enabled']))>
                        </div>
                    </div>
                    <p class="small mt-2 mb-0" role="status">{{ $settings['ready'] ? 'Provider configured. Selected scopes are enforced.' : 'Provider disabled or missing compatible credentials.' }}</p>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="type">reCAPTCHA version</label>
                    <select class="form-select" id="type" name="type"><option value="v2_checkbox">Google reCAPTCHA v2 Checkbox</option></select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="site_key">Public site key</label>
                    <input class="form-control" id="site_key" name="site_key" value="{{ is_string(old('site_key')) ? old('site_key') : $settings['site_key'] }}" maxlength="255">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="secret_key">Secret key</label>
                    <input type="password" autocomplete="new-password" class="form-control" id="secret_key" name="secret_key" maxlength="1000" aria-describedby="secret-key-help">
                    <p class="form-text" id="secret-key-help">{{ $settings['has_secret'] ? 'Encrypted secret configured.' : 'No encrypted secret configured.' }} Leave blank to keep the saved value.</p>
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="clear_secret" value="1" id="clear_secret">
                    <label class="form-check-label" for="clear_secret">Clear the saved secret while disabling the provider</label>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="hostnames">Approved production hostnames</label>
                    <textarea rows="2" class="form-control" id="hostnames" name="hostnames" required aria-describedby="hostnames-help">{{ is_string(old('hostnames')) ? old('hostnames') : implode("\n", $settings['hostnames']) }}</textarea>
                    <p class="form-text" id="hostnames-help">Use goldcheers.com.my and www.goldcheers.com.my with Google domain verification enabled.</p>
                    @if($settings['deployment_keys'])
                        <p class="form-text">This environment uses separate keys set by the deployment. Effective hosts: {{ implode(', ', $settings['effective_hosts']) ?: 'none configured' }}.</p>
                    @endif
                </div>

                <fieldset class="border-top pt-3">
                    <legend class="h5 mb-2 d-flex justify-content-between gap-2 flex-wrap">Form protection <span class="small text-muted fw-normal">{{ count(array_intersect_key(array_filter($selected), $scopes)) }}/{{ count($scopes) }} selected</span></legend>
                    @foreach($scopes as $key => [$label, $description])
                        <div class="d-flex justify-content-between gap-3 align-items-center border-bottom py-3">
                            <div><label class="fw-semibold" for="captcha-{{ $key }}">{{ $label }}</label><p class="text-muted small mb-0" id="captcha-{{ $key }}-description">{{ $description }}</p></div>
                            <div class="form-check form-switch m-0">
                                <input type="hidden" name="protected_scopes[{{ $key }}]" value="0">
                                <input class="form-check-input" type="checkbox" role="switch" id="captcha-{{ $key }}" name="protected_scopes[{{ $key }}]" value="1" aria-describedby="captcha-{{ $key }}-description" @checked($selected[$key] ?? false)>
                            </div>
                        </div>
                    @endforeach
                </fieldset>
                <div class="form-check my-3">
                    <input type="hidden" name="public_forms" value="0">
                    <input class="form-check-input" type="checkbox" value="1" id="public_forms" name="public_forms" @checked(old('public_forms', $settings['public_forms']))>
                    <label class="form-check-label" for="public_forms">Legacy policy for all public Custom Forms</label>
                </div>
                <p class="small">The legacy policy and the Custom Forms switch both require verification on public Custom Forms when the provider is enabled. A form individually set to require reCAPTCHA stays protected and cannot accept submissions if verification is unavailable.</p>
                <p class="small">Disabling the provider suspends the selected scopes. Verify staging keys and the authorised server recovery procedure before enabling authentication protection.</p>
                <button class="btn btn-primary w-100" type="submit">Save security settings</button>
            </form>
        </div>
    </div>
    <div class="card mt-3">
        <div class="card-body pt-4">
            <h2 class="h5">Verification test</h2>
            @if($settings['ready'])
                <form method="post" action="{{ route('forms.security.test') }}">
                    @csrf
                    <x-security.recaptcha scope="custom_forms" :provider-test="true" />
                    <button class="btn btn-outline-primary" type="submit">Verify test challenge</button>
                </form>
            @else
                <p>Save compatible keys and enable the provider before testing.</p>
            @endif
            <p class="form-text">Use the test first on staging with separate keys. Review the site and session on each protected route before activating production scopes.</p>
        </div>
    </div>
</x-admin-layout>
