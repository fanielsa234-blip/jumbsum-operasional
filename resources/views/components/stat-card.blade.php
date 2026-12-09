@props([
    'label',
    'value',
    'hint' => null,
    'hintVariant' => 'muted',
])

<div {{ $attributes->merge(['class' => 'js-stat-card']) }}>
    <p class="js-stat-label">{{ $label }}</p>
    <p class="js-stat-value">{{ $value }}</p>
    @if ($hint)
        <p class="js-stat-hint {{ $hintVariant === 'warning' ? 'is-warning' : '' }}">{{ $hint }}</p>
    @endif
</div>
