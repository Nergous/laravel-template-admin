@props(['action', 'keep' => [], 'reset' => null])

{{--
    Filter bar (GET). Selects apply at once, search on Enter or after a pause.
    Logic: resources/js/admin/modules/filters.js.
    keep — parameters that are not filters (kept, not counted); reset — the
    address of the unfiltered list when it differs from the form action.
--}}
@php
    $kept = ['per_page', 'sort', 'direction', ...$keep];
    $active = collect(request()->except(['page', 'search', 'file', ...$kept]))
        ->filter(fn ($value) => filled($value))
        ->count();
@endphp

<div class="filters {{ $active ? 'has-active' : '' }}" data-filters>
    <form method="GET" action="{{ $action }}" class="filters-form" id="filtersForm" role="search">
        @foreach ($kept as $param)
            @if (is_string(request($param)) && request($param) !== '')
                <input type="hidden" name="{{ $param }}" value="{{ request($param) }}">
            @endif
        @endforeach

        {{ $slot }}

        <button type="button" class="btn btn-secondary filters-toggle" data-action="toggle-filters" aria-expanded="false">
            <i data-feather="sliders" aria-hidden="true"></i>
            Фильтры
            @if ($active)
                <span class="btn-count">{{ $active }}</span>
            @endif
        </button>

        <div class="filters-extra">
            @if ($active || filled(request('search')))
                <a href="{{ $reset ?? $action }}" class="btn btn-ghost btn-sm filters-reset">
                    <i data-feather="x" aria-hidden="true"></i> Сбросить
                </a>
            @endif
        </div>
    </form>
</div>
