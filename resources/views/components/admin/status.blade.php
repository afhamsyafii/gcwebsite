@props(['value', 'tone' => null])

@php
    $tone ??= match (strtolower($value)) {
        'active', 'approved', 'open', 'published', 'accepted' => 'positive',
        'pending', 'on-hold', 'scheduled', 'unread' => 'pending',
        'rejected', 'suspended', 'failed', 'revoked' => 'negative',
        'delivered', 'read' => 'info',
        default => 'neutral',
    };
@endphp
<span {{ $attributes->class(['badge', 'admin-status-'.$tone]) }}>{{ ucfirst(str_replace(['-', '_'], ' ', $value)) }}</span>
