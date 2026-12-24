@props(['label', 'field', 'current', 'direction'])

@php
    $isCurrent = $current === $field;
    $next = $isCurrent && $direction === 'asc' ? 'desc' : 'asc';
    $arrow = $isCurrent ? ($direction === 'asc' ? '↑' : '↓') : '';
@endphp

{{-- A new sort starts from the first page. --}}
<a href="{{ request()->fullUrlWithQuery(['sort' => $field, 'direction' => $next, 'page' => null]) }}" class="sort-link"
    aria-label="Сортировать по «{{ $label }}»{{ $isCurrent ? ', сейчас '.($direction === 'asc' ? 'по возрастанию' : 'по убыванию') : '' }}">
    {{ $label }} <span aria-hidden="true">{{ $arrow }}</span>
</a>
