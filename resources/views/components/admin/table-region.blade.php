@props(['label' => 'Data table'])

<div {{ $attributes->class('table-responsive') }} aria-label="{{ $label }}" role="region" data-admin-scroll-region>
    {{ $slot }}
</div>
