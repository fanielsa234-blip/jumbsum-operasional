@props([
    'type' => 'info',
])

@php
    $typeClass = match ($type) {
        'success' => 'js-alert-success',
        'warning' => 'js-alert-warning',
        'danger', 'error' => 'js-alert-danger',
        default => '',
    };

    $iconName = match ($type) {
        'success' => 'check_circle',
        'warning' => 'warning',
        'danger', 'error' => 'error',
        default => 'info',
    };
@endphp

<div role="alert" {{ $attributes->merge(['class' => trim('js-alert '.$typeClass)]) }}>
    <span class="material-symbols-outlined js-icon-20">{{ $iconName }}</span>
    <div class="js-alert-content">
        {{ $slot }}
    </div>
</div>
