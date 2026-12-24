@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'hint' => null, 'required' => false, 'showError' => true, 'id' => null, 'remember' => true])

{{--
    name may be nested: "settings[seo][canonical_domain]"; errors and old() use dot notation.
    remember: false when another form of the page was sent with the same field name.
--}}
@php
    $key = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $id ??= str_replace('.', '-', $key);
@endphp

<x-admin.forms.field :name="$key" :for="$id" :label="$label" :hint="$hint" :required="$required" :show-error="$showError">
    <input type="{{ $type }}" name="{{ $name }}" id="{{ $id }}"
        value="{{ $type === 'password' ? '' : ($remember ? old($key, $value) : $value) }}" @required($required)
        @if ($showError && $errors->has($key)) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif {{ $attributes }}>
</x-admin.forms.field>
