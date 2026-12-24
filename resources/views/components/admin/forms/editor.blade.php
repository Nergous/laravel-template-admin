@props(['name', 'label' => null, 'value' => null, 'hint' => null, 'required' => false, 'media' => true])

{{--
    Rich text field (Quill) with a raw HTML mode. media — insert images from the
    media library (needs media.view). The server sanitizes the saved HTML.
--}}
@php
    $key = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $id = str_replace('.', '-', $key);
@endphp

<x-admin.forms.field :name="$key" :for="$id" :label="$label" :hint="$hint" :required="$required">
    <div class="html-editor" data-editor @if ($media && auth()->user()->can('media.view')) data-media @endif>
        <textarea name="{{ $name }}" id="{{ $id }}" rows="14" spellcheck="false" {{ $attributes }}>{{ old($key, $value) }}</textarea>
    </div>
</x-admin.forms.field>
