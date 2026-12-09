@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => null,
    'id' => null,
    'help' => null,
    'icon' => null,
    'required' => false,
])

@php
    $inputId = $id ?? $name;
    $resolvedValue = $type === 'password' ? '' : old($name, $value);
    $hasError = $errors->has($name);
    $hasIcon = $icon !== null && $type !== 'textarea';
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
        <div class="js-input-wrap">
            @if ($hasIcon)
                <span class="material-symbols-outlined js-icon-18 js-input-icon">{{ $icon }}</span>
            @endif
            <input
                id="{{ $inputId }}"
                name="{{ $name }}"
                type="{{ $type }}"
                @if ($type !== 'password') value="{{ $resolvedValue }}" @endif
                @if ($required) required @endif
                {{ $attributes->merge(['class' => 'js-input '.($hasIcon ? 'has-icon ' : '').($hasError ? 'is-invalid' : '')]) }}
            >
        </div>
    @endif

    @if ($help)
        <p class="js-field-help">{{ $help }}</p>
    @endif

    @error($name)
        <p class="js-field-error">{{ $message }}</p>
    @enderror
</div>
