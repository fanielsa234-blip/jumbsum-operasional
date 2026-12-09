@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
    'block' => false,
])

@php
    $variantClass = match ($variant) {
        'secondary' => 'js-btn-secondary',
        'edit' => 'js-btn-edit',
        'danger' => 'js-btn-danger',
        'outline-danger' => 'js-btn-outline-danger',
        default => 'js-btn-primary',
    };

    $sizeClass = $size === 'sm' ? 'js-btn-sm' : '';
    $blockClass = $block ? 'js-btn-block' : '';
    $classes = trim("js-btn {$variantClass} {$sizeClass} {$blockClass}");
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
