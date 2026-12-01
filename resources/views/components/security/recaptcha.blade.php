@props(['scope', 'formRequired' => false, 'providerTest' => false, 'defer' => false, 'showError' => true, 'company' => null])
@php
    $policy = app(\App\Services\Forms\Recaptcha::class)->widget(\App\Services\Forms\CaptchaScope::from($scope), $formRequired, $providerTest);
    $help = $scope === 'contact'
        ? (\App\Support\ContactLinks::email($company?->email) ?? \App\Support\ContactLinks::phone($company?->phone))
        : route('contact.index');
@endphp
@if($policy['required'])
    <div class="captcha-field" role="group" aria-label="Security verification" @if($policy['siteKey']) data-captcha-sitekey="{{ $policy['siteKey'] }}" @endif @if($defer) data-captcha-deferred @endif @if($help) data-captcha-help="{{ $help }}" @endif>
        <p class="captcha-field__label">Security verification</p>
        @if($policy['siteKey'])
            <div class="captcha-field__slot" data-captcha-slot></div>
            <p class="captcha-field__status" data-captcha-status role="status"></p>
            <noscript><p>Enable JavaScript to complete the security check.@if($help) For assistance, <a href="{{ $help }}">contact Gold-Cheers</a>.@endif</p></noscript>
            <p class="captcha-field__notice">Protected by Google reCAPTCHA. <a href="https://policies.google.com/privacy" rel="noreferrer">Privacy Policy</a> and <a href="https://policies.google.com/terms" rel="noreferrer">Terms of Service</a>.</p>
        @else
            <p role="status">Security verification is temporarily unavailable. Try again later.@if($help) For assistance, <a href="{{ $help }}">contact Gold-Cheers</a>.@endif</p>
        @endif
        @if($showError)
            @error('g-recaptcha-response')<p class="captcha-field__error" role="alert">{{ $message }}</p>@enderror
        @endif
    </div>
    @once
        @vite(['resources/css/recaptcha.css', 'resources/js/recaptcha.js'])
    @endonce
@endif
