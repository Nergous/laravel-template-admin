@props(['action', 'columns', 'query' => []])

{{-- Export of the filtered list to CSV or XLSX with a choice of columns. --}}
<button type="button" class="btn btn-secondary" data-action="open-modal" data-target="#export-modal">
    <i data-feather="download" aria-hidden="true"></i>
    <span class="btn-label">Экспорт</span>
</button>

@push('modals')
    <x-admin.ui.modal id="export-modal" title="Экспорт">
        <form method="GET" action="{{ $action }}" data-export>
            @foreach ($query as $name => $value)
                @if (is_array($value))
                    <input type="hidden" name="{{ $name }}" value="{{ implode(',', $value) }}">
                @elseif (filled($value))
                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                @endif
            @endforeach
            <input type="hidden" name="columns">
            <div class="modal-body">
                <fieldset class="export-columns">
                    <legend>Столбцы</legend>
                    @foreach ($columns as $column)
                        <label class="checkbox-label">
                            <input type="checkbox" data-export-column value="{{ $column['key'] }}" checked>
                            <span>{{ $column['label'] }}</span>
                        </label>
                    @endforeach
                </fieldset>
                <div class="field">
                    <label for="export-format">Формат</label>
                    <select id="export-format" name="format">
                        @foreach (\App\Enums\ExportFormat::cases() as $format)
                            <option value="{{ $format->value }}">{{ mb_strtoupper($format->value) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-action="close-modal">Отмена</button>
                <button type="submit" class="btn btn-primary">Скачать</button>
            </div>
        </form>
    </x-admin.ui.modal>
@endpush
