@props(['description' => null])

<header {{ $attributes->class('admin-page-heading') }}>
    <div class="min-w-0">
        <h1>{{ $title }}</h1>
        @if($description)<p>{{ $description }}</p>@endif
        @isset($intro){{ $intro }}@endisset
    </div>
    @if($slot->isNotEmpty())
        <div class="admin-page-actions">{{ $slot }}</div>
    @endif
</header>
