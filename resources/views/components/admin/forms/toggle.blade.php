@props(['name', 'label', 'checked' => false, 'hint' => null])

{{-- A switch that always sends 0 or 1. --}}
@php
    $key = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $disabled = $attributes->has('disabled') && $attributes->get('disabled') !== false;
@endphp

<div class="field">
    <label class="toggle-row">
        <span class="toggle-row-text">
            <b>{{ $label }}</b>
            @if ($hint)
                <span>{{ $hint }}</span>
            @endif
        </span>
        <input type="hidden" name="{{ $name }}" value="{{ $disabled ? ($checked ? 1 : 0) : 0 }}">
        <input type="checkbox" role="switch" class="switch" name="{{ $name }}" value="1"
            @checked(old($key, $checked)) {{ $attributes }}>
    </label>
    @error($key)
        <span class="error-message">{{ $message }}</span>
    @enderror
</div>
