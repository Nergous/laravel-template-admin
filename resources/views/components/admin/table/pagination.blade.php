@props(['items', 'options' => [10, 25, 50, 100]])

<div {{ $attributes->merge(['class' => 'table-footer']) }}>
    <span class="table-footer-info">
        Показано {{ $items->firstItem() }}–{{ $items->lastItem() }} из {{ $items->total() }}
    </span>

    @if ($items->total() > min($options))
        <form method="GET" action="{{ url()->current() }}" class="per-page-form">
            @foreach (request()->except(['page', 'per_page', 'file']) as $name => $value)
                @if (is_array($value))
                    @foreach ($value as $item)
                        <input type="hidden" name="{{ $name }}[]" value="{{ $item }}">
                    @endforeach
                @elseif (filled($value))
                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                @endif
            @endforeach
            <label for="per-page-select">Строк на странице</label>
            <select id="per-page-select" name="per_page" data-autosubmit>
                @foreach ($options as $option)
                    <option value="{{ $option }}" @selected($items->perPage() === $option)>{{ $option }}</option>
                @endforeach
            </select>
        </form>
    @endif

    @if ($items->hasPages())
        {{ $items->onEachSide(1)->links('vendor.pagination.default') }}
    @endif
</div>
