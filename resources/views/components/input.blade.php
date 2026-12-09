@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => null,
    'id' => null,
    'help' => null,
    'required' => false,
])

@php
    $inputId = $id ?? $name;
    $resolvedValue = $type === 'password' ? '' : old($name, $value);
    $hasError = $errors->has($name);
@endphp

<div class="js-form-group">
    @if ($label)
        <label for="{{ $inputId }}" class="js-label">
            {{ $label }}
            @if ($required)
                <span class="js-text-danger">*</span>
            @endif
        </label>
    @endif

    @if ($type === 'textarea')
        <textarea
            id="{{ $inputId }}"
            name="{{ $name }}"
            @if ($required) required @endif
            {{ $attributes->merge(['class' => 'js-textarea '.($hasError ? 'is-invalid' : '')]) }}
        >{{ $resolvedValue }}</textarea>
    @else
        <input
            id="{{ $inputId }}"
            name="{{ $name }}"
            type="{{ $type }}"
            @if ($type !== 'password') value="{{ $resolvedValue }}" @endif
            @if ($required) required @endif
            {{ $attributes->merge(['class' => 'js-input '.($hasError ? 'is-invalid' : '')]) }}
        >
    @endif

    @if ($help)
        <p class="js-field-help">{{ $help }}</p>
    @endif

    @error($name)
        <p class="js-field-error">{{ $message }}</p>
    @enderror
</div>
