@props([
    'title' => 'Belum ada data',
    'description' => null,
    'icon' => 'inbox',
])

<div {{ $attributes->merge(['class' => 'js-empty-state']) }}>
    <span class="js-icon-box js-icon-box-neutral">
        <span class="material-symbols-outlined js-icon-20">{{ $icon }}</span>
    </span>
    <p class="js-font-bold js-m-0">{{ $title }}</p>
    @if ($description)
        <p class="js-m-0">{{ $description }}</p>
    @endif
    @if (isset($action))
        <div class="js-mt-2">
            {{ $action }}
        </div>
    @endif
</div>
