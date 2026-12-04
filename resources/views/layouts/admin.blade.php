<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $staff = auth()->user();
        $brandName = $company?->brand_name ?: 'Gold-Cheers';
        $brandLogo = \App\Support\PublicImages::path($company?->logo_path)
            ? \App\Support\PublicImages::url($company->logo_path)
            : null;
        $home = Gate::allows('dashboard.view') ? route('admin.dashboard') : route('account.security');
    @endphp
    <title>{{ $location['label'] ?? (request()->routeIs('admin.notifications') ? 'Notifications' : 'Admin') }} · {{ $brandName }}</title>
    <link href="{{ \App\Support\PublicImages::url($company?->favicon_path) }}" rel="icon">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/simple-datatables/style.css') }}">
    @stack('admin-styles')
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="gc-admin">
    <a class="admin-skip-link" href="#main">Skip to content</a>
    <div class="admin-shell" data-admin-shell>
        @include('admin.shared.sidebar')
        <div class="admin-workspace">
            @include('admin.shared.header')
            <main id="main" class="admin-main" tabindex="-1">
                <x-admin.breadcrumbs :location="$location" :home="$home"/>
                {{ $slot }}
            </main>
        </div>
    </div>

    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('vendor/simple-datatables/simple-datatables.js') }}" defer></script>
    @if(request()->routeIs('admin.dashboard', 'dashboard') && Gate::allows('analytics.view'))
        <script src="{{ asset('vendor/apexcharts/apexcharts.min.js') }}" defer></script>
    @endif
    @if(request()->routeIs('pages.create', 'pages.edit', 'custom.pages.create', 'custom.pages.edit', 'knowledge.admin.articles.create', 'knowledge.admin.articles.edit', 'faq.admin.create', 'faq.admin.edit', 'services.create', 'services.edit', 'careers.create', 'careers.edit', 'insights.create', 'insights.edit', 'corporate-profile.index'))
        <script src="{{ asset('vendor/tinymce/tinymce.min.js') }}" defer></script>
    @endif
    @stack('admin-scripts')
</body>
</html>
