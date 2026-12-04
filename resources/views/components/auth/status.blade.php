@props(['message'])

@if ($message)
    <p class="auth-status" role="status">{{ $message }}</p>
@endif
