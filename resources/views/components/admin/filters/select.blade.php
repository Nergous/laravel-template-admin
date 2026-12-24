@props(['name', 'options', 'empty', 'selected' => null])

{{-- The empty option names the filter: there is no visible label. --}}
@php($current = (string) ($selected ?? request($name)))

<select name="{{ $name }}" data-filter-select aria-label="{{ $empty }}"
    {{ $attributes->merge(['class' => $current !== '' ? 'is-active' : '']) }}>
    <option value="">{{ $empty }}</option>
    @foreach ($options as $value => $label)
        <option value="{{ $value }}" @selected($current === (string) $value)>{{ $label }}</option>
    @endforeach
</select>
