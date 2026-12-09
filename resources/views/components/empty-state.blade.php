@props([
    'title' => 'Belum ada data',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'js-empty-state']) }}>
    <p class="js-font-bold">{{ $title }}</p>
    @if ($description)
        <p class="js-mt-1">{{ $description }}</p>
    @endif
    @if (isset($action))
        <div class="js-mt-3">
            {{ $action }}
        </div>
    @endif
</div>
