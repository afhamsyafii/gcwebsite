@props(['title', 'description' => null])

<section {{ $attributes->class('card') }}>
    <div class="card-body">
        <h2 class="card-title">{{ $title }}</h2>
        @if($description)<p class="text-body-secondary small">{{ $description }}</p>@endif
        {{ $slot }}
    </div>
</section>
