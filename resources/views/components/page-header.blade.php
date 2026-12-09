@props([
    'title',
    'subtitle' => null,
    'eyebrow' => null,
    'eyebrowIcon' => 'bolt',
])

<div {{ $attributes->merge(['class' => 'js-page-header']) }}>
    <div>
        @if ($eyebrow)
            <p class="js-eyebrow">
                <span class="material-symbols-outlined js-icon-16">{{ $eyebrowIcon }}</span>
                <span>{{ $eyebrow }}</span>
            </p>
        @endif
        <h1 class="js-page-header-title">{{ $title }}</h1>
        @if ($subtitle)
            <p class="js-page-header-subtitle">{{ $subtitle }}</p>
        @endif
    </div>

    @if (isset($actions))
        <div class="js-page-header-actions">
            {{ $actions }}
        </div>
    @endif
</div>
