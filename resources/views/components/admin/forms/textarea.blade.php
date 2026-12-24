@props(['name', 'label' => null, 'value' => null, 'hint' => null, 'required' => false, 'rows' => 4, 'max' => null])

@php
    $key = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $id = str_replace('.', '-', $key);
@endphp

<x-admin.forms.field :name="$key" :for="$id" :label="$label" :hint="$hint" :required="$required">
    <textarea name="{{ $name }}" id="{{ $id }}" rows="{{ $rows }}" @required($required)
        @error($key) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror {{ $attributes }}>{{ old($key, $value) }}</textarea>
    @if ($max)
        <span class="char-counter" data-counter-for="{{ $name }}" data-max="{{ $max }}">
            <span class="char-counter-current">0</span> / {{ $max }}
        </span>
    @endif
</x-admin.forms.field>
