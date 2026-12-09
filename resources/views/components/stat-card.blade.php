@props([
    'label',
    'value',
    'hint' => null,
    'hintVariant' => 'muted',
    'icon' => 'analytics',
    'highlight' => false,
])

<div {{ $attributes->merge(['class' => 'js-stat-card']) }}>
    <div class="js-stat-body">
        <p class="js-stat-label">{{ $label }}</p>
        <p class="js-stat-value {{ $highlight ? 'is-highlight' : '' }}">{{ $value }}</p>
        @if ($hint)
            <p class="js-stat-hint {{ $hintVariant === 'warning' ? 'is-warning' : '' }}">{{ $hint }}</p>
        @endif
    </div>

    <div class="js-stat-icon">
        <span class="material-symbols-outlined js-icon-20">{{ $icon }}</span>
    </div>
</div>
