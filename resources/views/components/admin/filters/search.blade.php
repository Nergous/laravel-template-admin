@props(['placeholder' => 'Поиск…', 'name' => 'search'])

<div class="filters-search">
    <i data-feather="search" aria-hidden="true"></i>
    <input type="search" name="{{ $name }}" value="{{ is_string(request($name)) ? request($name) : '' }}"
        placeholder="{{ $placeholder }}" aria-label="{{ $placeholder }}" data-filter-search autocomplete="off">
</div>
