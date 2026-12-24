@extends('admin.layouts.app')

@section('title', 'Резервные копии')

@inject('time', 'App\Services\System\DisplayTime')

@php
    $me = auth()->user();
    $canDownload = $me->can('backups.download');
    $canDelete = $me->can('backups.delete');
    $kinds = ['scheduled' => 'плановая', 'manual' => 'ручная', 'prerestore' => 'до восстановления'];
    $keepText = fn (int $count) => $count > 0 ? "{$count} последних" : 'все';
    $when = fn (string $iso) => $time->format(\Illuminate\Support\Carbon::parse($iso), 'd.m.Y H:i');
@endphp

@section('content')
    <div data-backups @if ($pending) data-pending @endif>
        <x-admin.ui.page-header title="Резервные копии" subtitle="Дампы базы данных">
            @if ($canDownload && $media['count'] > 0)
                <a href="{{ route('admin.backups.media') }}" class="btn btn-secondary">
                    <i data-feather="archive" aria-hidden="true"></i> Скачать медиа (ZIP)
                </a>
            @endif
            @can('backups.create')
                <form method="POST" action="{{ route('admin.backups.store') }}">
                    @csrf
                    <button type="submit" class="btn btn-primary" @disabled($pending)>
                        <i data-feather="plus" aria-hidden="true"></i> {{ $pending ? 'Создаётся…' : 'Создать копию' }}
                    </button>
                </form>
            @endcan
        </x-admin.ui.page-header>

        <p class="text-muted page-intro">
            Плановые копии создаёт команда <code>app:db-backup</code> по расписанию, ручные — кнопка справа.
            Хранятся плановые — {{ $keepText($keep['scheduled']) }}, ручные — {{ $keepText($keep['manual']) }}.
            Файл содержит все учётные записи и настройки — скачивайте его только на доверенные устройства.
            @if ($offsite)
                Копии дублируются на диск <code>{{ $offsite }}</code>.
            @endif
            Все действия записываются в журнал. Восстановление из копии —
            <code>php artisan app:db-restore имя-файла</code>.
            @if ($driver)
                Драйвер БД: <code>{{ $driver }}</code>.
            @endif
        </p>

        @if ($pending)
            <div class="alert alert-info" role="status">
                <span class="spinner" aria-hidden="true"></span>
                Копия создаётся в фоне. Список обновится автоматически.
            </div>
        @elseif ($lastFailure)
            <div class="alert alert-danger" role="alert">
                <strong>Последняя ручная копия не создана.</strong>
                {{ $lastFailure['message'] }} ({{ $when($lastFailure['at']) }})
            </div>
        @endif

        @if ($scheduleWarning)
            <div class="alert alert-warning">
                <strong>Плановое резервное копирование.</strong>
                {{ $scheduleWarning['message'] }}
                @if ($scheduleWarning['at'])
                    ({{ $when($scheduleWarning['at']) }})
                @endif
            </div>
        @endif

        @if ($media['count'] > 0)
            <div class="alert alert-warning">
                <strong>Файлы медиатеки в копию не входят.</strong>
                Дамп содержит только базу данных. Файлы медиатеки ({{ $media['count'] }} шт.,
                {{ \App\Support\FileSize::format($media['bytes']) }}) лежат на диске
                <code>{{ $media['disk'] }}</code> в <code>{{ $media['path'] }}</code> — скачайте их
                ZIP-архивом или копируйте отдельно. Без них восстановленная база будет ссылаться на
                отсутствующие изображения и PDF.
            </div>
        @endif

        <section class="card card-table">
            @if ($backups)
                <ul class="backup-list">
                    @foreach ($backups as $file)
                        <li class="backup-row">
                            <i data-feather="database" aria-hidden="true"></i>
                            <div class="backup-row-main">
                                <span class="backup-row-head">
                                    <b>{{ $file['name'] }}</b>
                                    <x-admin.ui.badge :tone="$file['kind'] === 'manual' ? 'primary' : 'neutral'">
                                        {{ $kinds[$file['kind']] ?? $file['kind'] }}
                                    </x-admin.ui.badge>
                                </span>
                                <span class="text-muted">
                                    {{ $when($file['created_at']) }} ·
                                    {{ \Illuminate\Support\Carbon::parse($file['created_at'])->diffForHumans() }} ·
                                    {{ \App\Support\FileSize::format($file['size']) }}
                                </span>
                            </div>
                            <div class="row-actions">
                                @if ($canDownload)
                                    <a href="{{ route('admin.backups.download', $file['name']) }}"
                                        class="btn btn-secondary btn-sm" aria-label="Скачать {{ $file['name'] }}">
                                        <i data-feather="download" aria-hidden="true"></i> Скачать
                                    </a>
                                @endif
                                @if ($canDelete)
                                    <form method="POST" action="{{ route('admin.backups.destroy', $file['name']) }}"
                                        data-confirm="Файл «{{ $file['name'] }}» будет удалён с сервера без возможности восстановления.{{ $offsite ? ' Копия на внешнем диске останется.' : '' }}"
                                        data-confirm-title="Удалить резервную копию?" data-confirm-label="Удалить"
                                        data-confirm-tone="danger">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-ghost btn-icon btn-sm btn-ghost-danger"
                                            aria-label="Удалить {{ $file['name'] }}">
                                            <i data-feather="trash-2" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <x-admin.ui.empty title="Копий пока нет" icon="shield">
                    <p class="text-muted">
                        {{ $me->can('backups.create')
                            ? 'Создайте первую копию кнопкой выше или настройте запуск app:db-backup по расписанию.'
                            : 'Резервные копии появятся здесь после запуска app:db-backup.' }}
                    </p>
                </x-admin.ui.empty>
            @endif
        </section>
    </div>
@endsection
