@props([
    'title',
    'subtitle' => null,
    'icon' => 'folder_open',
    'iconVariant' => 'primary',
    'pill' => null,
])

@php
    $iconBoxClass = match ($iconVariant) {
        'secondary' => 'js-icon-box js-icon-box-secondary',
        'neutral' => 'js-icon-box js-icon-box-neutral',
        default => 'js-icon-box',
    };
@endphp

<section {{ $attributes->merge(['class' => 'js-section-card']) }}>
    <div class="js-section-header">
        <div class="js-section-header-left">
            <span class="{{ $iconBoxClass }}">
                <span class="material-symbols-outlined js-icon-18">{{ $icon }}</span>
            </span>
            <div>
                <h3 class="js-section-title">{{ $title }}</h3>
                @if ($subtitle)
                    <p class="js-section-subtitle">{{ $subtitle }}</p>
                @endif
            </div>
        </div>

        @if (isset($headerRight))
            <div>{{ $headerRight }}</div>
        @elseif ($pill)
            <x-badge variant="neutral">{{ $pill }}</x-badge>
        @endif
    </div>

    <div class="js-stack">
        {{ $slot }}
    </div>
</section>
