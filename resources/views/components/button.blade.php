@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
    'block' => false,
    'icon' => null,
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
        @if ($icon)
            <span class="material-symbols-outlined js-icon-18">{{ $icon }}</span>
        @endif
        <span>{{ $slot }}</span>
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)
            <span class="material-symbols-outlined js-icon-18">{{ $icon }}</span>
        @endif
        <span>{{ $slot }}</span>
    </button>
@endif
