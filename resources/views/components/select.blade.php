@props([
    'name',
    'label' => null,
    'options' => [],
    'selected' => null,
    'placeholder' => null,
    'id' => null,
    'help' => null,
    'required' => false,
])

@php
    $selectId = $id ?? $name;
    $currentValue = (string) old($name, $selected ?? '');
    $hasError = $errors->has($name);
@endphp

<div class="js-form-group">
    @if ($label)
        <label for="{{ $selectId }}" class="js-label">
            {{ $label }}
            @if ($required)
                <span class="js-text-danger">*</span>
            @endif
        </label>
    @endif

    <select
        id="{{ $selectId }}"
        name="{{ $name }}"
        @if ($required) required @endif
        {{ $attributes->merge(['class' => 'js-select '.($hasError ? 'is-invalid' : '')]) }}
    >
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif

        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($currentValue === (string) $optionValue)>
                {{ $optionLabel }}
            </option>
        @endforeach

        {{ $slot }}
    </select>

    @if ($help)
        <p class="js-field-help">{{ $help }}</p>
    @endif

    @error($name)
        <p class="js-field-error">{{ $message }}</p>
    @enderror
</div>
