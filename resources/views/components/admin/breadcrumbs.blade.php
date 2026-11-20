@props(['location' => null, 'home'])

<nav aria-label="Breadcrumb" class="admin-breadcrumbs">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ $home }}">Admin</a></li>
        @if($location && $location['group'] !== 'Overview')
            <li class="breadcrumb-item d-none d-sm-block">{{ $location['group'] }}</li>
        @endif
        @if($location && !$location['current'] && $location['url'] && $location['group'] !== 'Overview')
            <li class="breadcrumb-item"><a href="{{ $location['url'] }}">{{ $location['label'] }}</a></li>
        @else
            <li class="breadcrumb-item active" aria-current="page">{{ $location['label'] ?? 'Notifications' }}</li>
        @endif
    </ol>
</nav>
