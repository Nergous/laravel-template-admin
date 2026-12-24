@props(['items' => null, 'emptyText' => 'Данные не найдены', 'emptyIcon' => 'inbox', 'key' => null])

{{--
    Table in a card with the footer: "shown X–Y of N", rows per page, pagination.
    key — enables the column picker (headers with data-col are optional columns).
--}}
<div {{ $attributes->merge(['class' => 'card card-table']) }}>
    <div class="table-scroll">
        <table class="table" @if ($key) data-columns="{{ $key }}" @endif>
            <thead>
                <tr>
                    {{ $thead }}
                </tr>
            </thead>
            <tbody>
                {{ $slot }}

                @if ($items && $items->isEmpty())
                    <tr class="table-empty-row">
                        <td colspan="100">
                            <x-admin.ui.empty :title="$emptyText" :icon="$emptyIcon">
                                @if (array_filter(request()->except(['page', 'sort', 'direction', 'per_page'])))
                                    <a href="{{ url()->current() }}" class="btn btn-secondary btn-sm">Сбросить фильтры</a>
                                @endif
                            </x-admin.ui.empty>
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>

    @if ($items instanceof \Illuminate\Pagination\LengthAwarePaginator && $items->total() > 0)
        <x-admin.table.pagination :items="$items" />
    @endif
</div>
