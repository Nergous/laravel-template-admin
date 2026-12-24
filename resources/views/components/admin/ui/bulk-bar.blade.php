@props(['total', 'filters' => []])

{{--
    Floating bar of bulk actions, shown when rows are checked. Actions go into the
    slot as <form data-bulk-form> or buttons opening a modal with such a form.
    filters — list filters sent with "select all found" (all=1).
--}}
@php
    // Not @json: Blade splits its expression on commas and drops the escaping.
    $picked = array_filter($filters, fn ($value) => filled($value));
@endphp
<div class="floating-action-bar bulk-bar" id="bulk-bar" role="region" aria-label="Действия с выбранными"
    data-total="{{ $total }}" data-filters="{{ json_encode($picked, JSON_UNESCAPED_UNICODE) }}">
    <span class="bulk-bar-count" data-bulk-count aria-live="polite">Выбрано: 0</span>

    <button type="button" class="btn btn-ghost btn-sm" data-action="bulk-select-all" data-bulk-all hidden>
        Выбрать все найденные ({{ $total }})
    </button>

    <button type="button" class="btn btn-ghost btn-sm" data-action="uncheck-all">
        <i data-feather="x" aria-hidden="true"></i> Снять
    </button>

    <span class="bulk-bar-divider" aria-hidden="true"></span>

    {{ $slot }}
</div>
