@props([
    'variant' => 'primary',
])

@php
    $variantClass = match ($variant) {
        'neutral' => 'js-badge-neutral',
        'success' => 'js-badge-success',
        'warning' => 'js-badge-warning',
        'danger' => 'js-badge-danger',
        default => '',
    };
@endphp

<span {{ $attributes->merge(['class' => trim('js-badge '.$variantClass)]) }}>
    {{ $slot }}
</span>
