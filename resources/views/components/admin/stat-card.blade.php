@props(['label', 'value', 'icon', 'href' => null])

<div class="card admin-stat-card">
    <div class="card-body">
        <span class="admin-stat-icon" aria-hidden="true"><i class="bi bi-{{ $icon }}"></i></span>
        <div class="min-w-0">
            <div class="admin-stat-label">
                @if($href)<a href="{{ $href }}">{{ $label }}</a>@else{{ $label }}@endif
            </div>
            <p class="admin-stat-value">{{ number_format($value) }}</p>
            @if($slot->isNotEmpty())<div class="admin-stat-detail">{{ $slot }}</div>@endif
        </div>
    </div>
</div>
