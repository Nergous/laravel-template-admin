@props(['name', 'options', 'label' => null, 'selected' => null, 'hint' => null, 'required' => false, 'empty' => false])

@php
    $key = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $id = str_replace('.', '-', $key);
@endphp

<x-admin.forms.field :name="$key" :for="$id" :label="$label" :hint="$hint" :required="$required">
    <select name="{{ $name }}" id="{{ $id }}" @required($required)
        @error($key) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror {{ $attributes }}>
        @if ($empty !== false)
            <option value="">{{ $empty }}</option>
        @endif
        @foreach ($options as $value => $text)
            <option value="{{ $value }}" @selected((string) old($key, $selected) === (string) $value)>{{ $text }}</option>
        @endforeach
    </select>
</x-admin.forms.field>
