@props(['id', 'title', 'open' => false, 'wide' => false])

{{-- Opened by data-action="open-modal" data-target="#id"; data-action="close-modal" closes it. --}}
<div class="modal {{ $open ? 'show' : '' }}" id="{{ $id }}" role="dialog" aria-modal="true" aria-labelledby="{{ $id }}-title">
    <div {{ $attributes->class(['modal-content', 'modal-wide' => $wide]) }}>
        <div class="modal-header">
            <h3 class="modal-title" id="{{ $id }}-title">{{ $title }}</h3>
        </div>
        {{ $slot }}
    </div>
</div>
