@props([
    'title',
    'subtitle' => null,
])

<div {{ $attributes->merge(['class' => 'js-page-header']) }}>
    <div>
        <h2 class="js-page-header-title">{{ $title }}</h2>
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
