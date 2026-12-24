@props(['name', 'label' => null, 'hint' => null, 'required' => false, 'for' => null, 'showError' => true])

{{-- showError: false when another form of the page owns the error of this name. --}}

{{-- Label, control (slot), hint and the validation error of one field. --}}
@php($id = $for ?? str_replace(['[', ']', '.'], ['-', '', '-'], $name))

<div {{ $attributes->class(['field', 'has-error' => $showError && $errors->has($name)]) }}>
    @if ($label)
        <label for="{{ $id }}">
            {{ $label }}
            @if ($required)
                <span class="required" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    {{ $slot }}

    @if ($hint)
        <span class="field-hint" id="{{ $id }}-hint">{{ $hint }}</span>
    @endif

    @if ($showError && $errors->has($name))
        <span class="error-message" id="{{ $id }}-error">
            <i data-feather="alert-circle" aria-hidden="true"></i>
            <span>{{ $errors->first($name) }}</span>
        </span>
    @endif
</div>
