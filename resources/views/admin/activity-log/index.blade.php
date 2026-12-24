@extends('admin.layouts.app')

@section('title', 'Журнал действий')

@inject('time', 'App\Services\System\DisplayTime')

@php
    $today = $time->now();
    $presets = [0 => 'Сегодня', 6 => '7 дней', 29 => '30 дней'];
    $applied = array_filter($filters, fn ($value) => $value !== null);
    $canClear = auth()->user()->can('activity-log.delete');
@endphp

@section('content')
    <x-admin.ui.page-header title="Журнал действий" :subtitle="'Событий: '.$logs->total()">
        @if ($logs->total() > 0)
            <x-admin.ui.export :action="route('admin.activity-log.export')" :columns="$exportColumns" :query="$applied" />
        @endif
        @if ($canClear)
            <button type="button" class="btn btn-secondary" data-action="open-modal" data-target="#clear-log-modal">
                <i data-feather="trash-2" aria-hidden="true"></i>
                <span class="btn-label">Очистить журнал</span>
            </button>
        @endif
    </x-admin.ui.page-header>

    <x-admin.filters.filters :action="route('admin.activity-log.index')">
        <x-admin.filters.multi name="action" label="Все действия" :options="$actions" />
        <x-admin.filters.multi name="subject_type" label="Все объекты" :options="$subjectTypes"
            data-resets="subject_id" />
        <x-admin.filters.multi name="user_id" label="Все пользователи" :options="$actors" />
        <x-admin.filters.date name="date_from" label="С" />
        <x-admin.filters.date name="date_to" label="По" />
        @if ($filters['subject_id'])
            <input type="hidden" name="subject_id" value="{{ $filters['subject_id'] }}">
        @endif
    </x-admin.filters.filters>

    <div class="filter-chip-row" role="group" aria-label="Быстрый период">
        @foreach ($presets as $days => $label)
            @php
                $from = $today->copy()->subDays($days)->toDateString();
                $active = $filters['date_from'] === $from && $filters['date_to'] === $today->toDateString();
            @endphp
            <a href="{{ request()->fullUrlWithQuery(['date_from' => $from, 'date_to' => $today->toDateString(), 'page' => null]) }}"
                @class(['filter-chip', 'is-active' => $active]) @if ($active) aria-current="true" @endif>{{ $label }}</a>
        @endforeach
        @if ($filters['subject_id'])
            <a href="{{ request()->fullUrlWithQuery(['subject_id' => null, 'page' => null]) }}" class="filter-chip is-active">
                Объект: {{ $subjectLabel ?? '#'.$filters['subject_id'] }} ✕
            </a>
        @endif
    </div>

    <section class="card card-table">
        @if ($logs->isEmpty())
            @if ($applied)
                <x-admin.ui.empty title="Нет событий по выбранным фильтрам" icon="filter">
                    <a href="{{ route('admin.activity-log.index') }}" class="btn btn-secondary btn-sm">Сбросить фильтры</a>
                </x-admin.ui.empty>
            @else
                <x-admin.ui.empty title="Событий пока нет" icon="activity" />
            @endif
        @else
            <ul class="log-list">
                @foreach ($logs as $entry)
                    <li>
                        <details class="log-entry">
                            <summary class="dashboard-activity-item">
                                {{-- No link here: a summary must not hold interactive elements. --}}
                                <x-admin.activity.line :entry="$entry" :link="false" />
                            </summary>
                            <div class="log-entry-details">
                                <p class="text-muted">
                                    {{ $entry['subject_type'] }} ·
                                    {{ $entry['created_at'] ? $time->format(\Illuminate\Support\Carbon::parse($entry['created_at']), 'd.m.Y H:i:s') : '—' }}
                                    @if ($entry['subject_url'])
                                        · <a href="{{ $entry['subject_url'] }}">Открыть запись</a>
                                    @endif
                                </p>
                                @if (is_array($entry['changes']) && $entry['changes'])
                                    <table class="table diff-table">
                                        <thead>
                                            <tr>
                                                <th scope="col">Поле</th>
                                                <th scope="col">Было</th>
                                                <th scope="col">Стало</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($entry['changes'] as $field => $pair)
                                                @php
                                                    [$old, $new] = is_array($pair) && array_is_list($pair) && count($pair) === 2 ? $pair : [null, $pair];
                                                    $diff = \App\Support\ValueDiff::between($old, $new);
                                                @endphp
                                                <tr>
                                                    <th scope="row" title="{{ $field }}">{{ $fieldLabels[$field] ?? $field }}</th>
                                                    @foreach (['old', 'new'] as $side)
                                                        <td data-label="{{ $side === 'old' ? 'Было' : 'Стало' }}"
                                                            class="diff-{{ $side }}">
                                                            @forelse ($diff[$side] as $segment)
                                                                <span @class(['diff-item' => is_array($old), 'diff-mark' => $segment['changed']])>{{ $segment['text'] }}</span>
                                                            @empty
                                                                —
                                                            @endforelse
                                                        </td>
                                                    @endforeach
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                @else
                                    <p class="text-muted">Изменения не зафиксированы.</p>
                                @endif
                            </div>
                        </details>
                    </li>
                @endforeach
            </ul>

            @if ($logs->hasPages())
                <div class="table-footer">
                    <span class="table-footer-info">
                        Показано {{ $logs->firstItem() }}–{{ $logs->lastItem() }} из {{ $logs->total() }}
                    </span>
                    {{ $logs->onEachSide(1)->links('vendor.pagination.default') }}
                </div>
            @endif
        @endif
    </section>
@endsection

@push('modals')
    @if ($canClear)
        <x-admin.ui.modal id="clear-log-modal" title="Очистить журнал" :open="$errors->has('before')">
            <form method="POST" action="{{ route('admin.activity-log.clear') }}">
                @csrf
                @method('DELETE')
                <div class="modal-body">
                    <p>Удалит все события раньше выбранной даты. События за выбранный день и позже останутся. Действие
                        необратимо.</p>
                    <x-admin.forms.input name="before" type="date" label="Удалить события до даты"
                        max="{{ $today->toDateString() }}" required />
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-action="close-modal">Отмена</button>
                    <button type="submit" class="btn btn-danger">Очистить</button>
                </div>
            </form>
        </x-admin.ui.modal>
    @endif
@endpush
