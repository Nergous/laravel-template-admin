@props(['name', 'label'])

<label class="filters-date">
    <span>{{ $label }}</span>
    <input type="date" name="{{ $name }}" value="{{ is_string(request($name)) ? request($name) : '' }}" data-filter-select @class(['is-active' => filled(request($name))])>
</label>
