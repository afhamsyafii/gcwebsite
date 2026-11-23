@props(['title', 'href'])

<section class="card">
    <div class="card-header admin-section-heading">
        <h2>{{ $title }}</h2>
        <a class="small fw-semibold" href="{{ $href }}" aria-label="View all: {{ $title }}">View all <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </div>
    <div class="card-body">{{ $slot }}</div>
</section>
