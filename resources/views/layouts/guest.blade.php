@php
    $branding = \App\Models\CompanyDetails::orderBy('id')->first(['brand_name', 'company_name', 'logo_path', 'favicon_path']);
    $brandName = $branding?->brand_name ?: 'Gold-Cheers';
    $companyName = $branding?->company_name ?: 'Gold-Cheers Holding (M) Sdn. Bhd.';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex,nofollow">
    <meta name="referrer" content="no-referrer">
    <title>{{ $title ?? $brandName }}</title>
    <link rel="icon" href="{{ \App\Support\PublicImages::url($branding?->favicon_path) }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.css') }}">
    @vite(['resources/css/auth.css', 'resources/js/auth.js'])
</head>
<body class="auth-page">
    <div class="auth-shell">
        <aside class="auth-brand" aria-label="{{ $brandName }}">
            <a class="auth-brand-home" href="/" aria-label="Gold-Cheers homepage">
                <span class="auth-brand-mark">
                    <img src="{{ \App\Support\PublicImages::url($branding?->logo_path) }}" alt="" aria-hidden="true">
                </span>
                <span>
                    <strong>{{ $brandName }}</strong>
                    <small>Digital Workspace</small>
                </span>
            </a>
            <div class="auth-brand-message">
                <p class="auth-brand-eyebrow">Innovation. Technology. Solutions.</p>
                <p class="auth-brand-title">Your digital<br class="auth-brand-break"> workspace.</p>
                <p class="auth-brand-description">One connected environment for managing your organization's digital experiences.</p>
            </div>
            <p class="auth-brand-footer">{{ $companyName }}</p>
        </aside>

        <div class="auth-workspace">
            <nav class="auth-navigation" aria-label="Website navigation">
                <a href="/">
                    <i class="bi bi-arrow-left" aria-hidden="true"></i>
                    Back to website
                </a>
            </nav>
            <main class="auth-content" id="main">
                {{ $slot }}
                <p class="auth-notice">For authorized personnel only.</p>
            </main>
            <footer class="auth-footer">
                @if (Route::has('privacy'))
                    <a href="{{ route('privacy') }}">Privacy notice</a>
                    <span aria-hidden="true">·</span>
                @endif
                <span>© {{ now()->year }} {{ $brandName }}</span>
            </footer>
        </div>
    </div>
</body>
</html>
