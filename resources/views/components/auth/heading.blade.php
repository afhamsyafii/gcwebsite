@props(['title', 'description', 'icon' => 'lock'])

<header class="auth-heading">
    <span class="auth-heading-icon" aria-hidden="true"><i class="bi bi-{{ $icon }}"></i></span>
    <h1>{{ $title }}</h1>
    <p>{{ $description }}</p>
</header>
