@props(['name', 'label' => null, 'value' => null, 'hint' => null, 'type' => 'image', 'store' => 'url'])

{{--
    A file chosen from the media library. store: "url" or "id" — what the hidden
    field sends. value — the current URL (store="url") or a Media model (store="id").
--}}
@php
    $key = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $id = str_replace('.', '-', $key);
    $current = old($key, $value instanceof \App\Models\Media ? $value->id : $value);
    $preview = $value instanceof \App\Models\Media ? $value->thumbUrl() : $current;
    $canPick = auth()->user()->can('media.view');
@endphp

<x-admin.forms.field :name="$key" :for="$id" :label="$label" :hint="$hint">
    <div class="media-field" data-media-field data-type="{{ $type }}" data-store="{{ $store }}">
        <input type="hidden" name="{{ $name }}" id="{{ $id }}" value="{{ $current }}">
        <div class="media-field-preview" data-media-preview @if (! $preview) hidden @endif>
            <img src="{{ $preview }}" alt="">
        </div>
        @if ($canPick)
            <div class="media-field-actions">
                <button type="button" class="btn btn-secondary btn-sm" data-media-choose>
                    <i data-feather="image" aria-hidden="true"></i> {{ $current ? 'Заменить' : 'Выбрать' }}
                </button>
                <button type="button" class="btn btn-ghost btn-sm" data-media-remove @if (! $current) hidden @endif>
                    Убрать
                </button>
            </div>
        @endif
    </div>
</x-admin.forms.field>
