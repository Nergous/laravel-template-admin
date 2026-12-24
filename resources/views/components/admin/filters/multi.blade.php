@props(['name', 'options', 'label'])

{{-- Several values of one filter: name[] parameters, any of them matches. --}}
@php
    $selected = \App\Support\FilterValues::strings(request($name));
    $summary = match (count($selected)) {
        0 => $label,
        1 => $options[$selected[0]] ?? $selected[0],
        default => $label.': '.count($selected),
    };
@endphp

<details {{ $attributes->class(['filter-multi', 'is-active' => $selected !== []]) }} data-dropdown data-filter-multi>
    <summary>
        <span>{{ $summary }}</span>
        <i data-feather="chevron-down" aria-hidden="true"></i>
    </summary>
    <div class="filter-multi-menu" role="group" aria-label="{{ $label }}">
        @foreach ($options as $value => $text)
            <label class="checkbox-label">
                <input type="checkbox" name="{{ $name }}[]" value="{{ $value }}" @checked(in_array((string) $value, $selected, true))>
                <span>{{ $text }}</span>
            </label>
        @endforeach
    </div>
</details>
