@props(['icon' => 'inbox'])

<div {{ $attributes->class('admin-empty-state') }}>
    <i class="bi bi-{{ $icon }}" aria-hidden="true"></i>
    {{ $slot }}
</div>
