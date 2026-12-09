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
@endphp

<div role="alert" {{ $attributes->merge(['class' => trim('js-alert '.$typeClass)]) }}>
    {{ $slot }}
</div>
