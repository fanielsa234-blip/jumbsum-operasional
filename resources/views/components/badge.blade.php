@props([
    'variant' => 'primary',
    'icon' => null,
])

@php
    $variantClass = match ($variant) {
        'secondary' => 'js-badge-secondary',
        'neutral' => 'js-badge-neutral',
        'success' => 'js-badge-success',
        'warning' => 'js-badge-warning',
        'danger' => 'js-badge-danger',
        default => '',
    };
@endphp

<span {{ $attributes->merge(['class' => trim('js-badge '.$variantClass)]) }}>
    @if ($icon)
        <span class="material-symbols-outlined js-icon-16">{{ $icon }}</span>
    @endif
    <span>{{ $slot }}</span>
</span>
