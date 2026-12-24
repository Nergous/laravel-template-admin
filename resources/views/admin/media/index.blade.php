@extends('admin.layouts.app')

@section('title', 'Медиатека')

@inject('time', 'App\Services\System\DisplayTime')

@php
    use App\Support\Media\MediaFolderPath;

    $me = auth()->user();
    // The form that failed validation is reopened with what was typed.
    $sent = $errors->any() ? old('_form') : null;
    $canUpload = $me->can('media.upload');
    $canEdit = $me->can('media.edit');
    $canDelete = $me->can('media.delete');
    $selectable = $canEdit || $canDelete;

    $current = $filters->folder ?? '';
    $wholeLibrary = $filters->wholeLibrary();
    $baseName = fn (string $path) => \Illuminate\Support\Str::afterLast($path, '/');
    $folderNames = array_map(fn (array $entry) => $entry['folder']->name, $folders);

    // Subfolders of the open level head the first page, as in a file manager; a
    // search narrows them by name, the usage filter is about files and hides them.
    $entries = [];
    if ($filters->usage === null && $media->currentPage() === 1) {
        $needle = mb_strtolower($filters->search);
        foreach ($folders as $entry) {
            $name = $entry['folder']->name;
            $inLevel = $wholeLibrary || mb_strtolower((string) MediaFolderPath::parent($name)) === mb_strtolower($current);
            if ($inLevel && ($needle === '' || str_contains(mb_strtolower($baseName($name)), $needle))) {
                $entries[] = $entry;
            }
        }
        if ($currentSort === 'original_name' && $currentDirection === 'desc') {
            $entries = array_reverse($entries);
        }
    }

    $typeLabels = ['image' => 'Фото', 'video' => 'Видео', 'audio' => 'Аудио', 'document' => 'Документы', 'other' => 'Другое'];
    $typeIcons = ['video' => 'film', 'audio' => 'music', 'document' => 'file-text', 'other' => 'file'];
    $sorts = [
        'created_at:desc' => 'Сначала новые', 'created_at:asc' => 'Сначала старые',
        'original_name:asc' => 'По имени, А → Я', 'original_name:desc' => 'По имени, Я → А',
        'size:desc' => 'Сначала большие', 'size:asc' => 'Сначала маленькие',
        'mime_type:asc' => 'По типу, А → Я', 'mime_type:desc' => 'По типу, Я → А',
    ];

    $folderUrl = fn (string $folder) => route('admin.media.index', array_filter([
        'folder' => $folder,
        'type' => $filters->type?->value,
        'sort' => request('sort'),
        'direction' => request('direction'),
        'per_page' => request('per_page'),
    ]));
    $parent = $current !== '' ? (string) MediaFolderPath::parent($current) : '';

    // Filters of "select all found": the list as it is shown.
    $bulkFilters = array_filter($filters->toArray(), fn (string $value) => $value !== '');
@endphp

@section('content')
    <div data-media-library data-folder="{{ $current }}" data-timezone="{{ $time->zone() }}"
        data-rules='@json($uploadRules)'
        @if ($canUpload) data-upload-url="{{ route('admin.media.store') }}" @endif
        data-show-url="{{ route('admin.media.show', '__ID__') }}">

        <x-admin.ui.page-header title="Медиатека" :subtitle="'Файлов: '.$media->total()">
            @if ($canEdit)
                <button type="button" class="btn btn-secondary" data-action="open-modal" data-target="#new-folder-modal">
                    <i data-feather="folder-plus" aria-hidden="true"></i>
                    <span class="btn-label">Новая папка</span>
                </button>
            @endif
            @if ($canUpload)
                <label class="btn btn-primary">
                    <i data-feather="upload" aria-hidden="true"></i> Загрузить
                    <input type="file" class="sr-only" multiple data-upload-input
                        accept="{{ implode(',', array_map(fn (string $ext) => '.'.$ext, $uploadRules['extensions'])) }}">
                </label>
            @endif
        </x-admin.ui.page-header>

        @if ($canUpload)
            <div class="upload-status" role="status" data-upload-status hidden>
                <span data-upload-text></span>
                <progress max="100" data-upload-progress></progress>
            </div>
            <div class="drop-overlay" data-drop-overlay hidden>
                <i data-feather="upload-cloud" aria-hidden="true"></i>
                <span>Отпустите файлы, чтобы загрузить{{ $current !== '' ? ' в «'.$baseName($current).'»' : '' }}</span>
            </div>
        @endif

        <x-admin.filters.filters :action="route('admin.media.index')" :keep="['folder', 'type']"
            :reset="route('admin.media.index', array_filter(['folder' => $current]))">
            <x-admin.filters.search :placeholder="$current !== '' ? 'Поиск в этой папке…' : 'Поиск по всей медиатеке…'" />
            <x-admin.filters.select name="usage" empty="Все файлы"
                :options="['used' => 'Используются', 'unused' => 'Не используются', 'no_alt' => 'Без альтернативного текста']" />
            <select aria-label="Сортировка" data-sort-select>
                @foreach ($sorts as $value => $label)
                    <option value="{{ $value }}" @selected($value === $currentSort.':'.$currentDirection)>{{ $label }}</option>
                @endforeach
            </select>
        </x-admin.filters.filters>

        <div class="media-controls">
            <div class="filter-chip-row" role="group" aria-label="Тип файлов">
                <a href="{{ request()->fullUrlWithQuery(['type' => null, 'page' => null, 'file' => null]) }}"
                    @class(['filter-chip', 'is-active' => $filters->type === null])>Все ({{ array_sum($typeCounts) }})</a>
                @foreach ($typeLabels as $type => $label)
                    @if (($typeCounts[$type] ?? 0) > 0 || $filters->type?->value === $type)
                        <a href="{{ request()->fullUrlWithQuery(['type' => $type, 'page' => null, 'file' => null]) }}"
                            @class(['filter-chip', 'is-active' => $filters->type?->value === $type])>{{ $label }} ({{ $typeCounts[$type] ?? 0 }})</a>
                    @endif
                @endforeach
            </div>
            <div class="view-switch" role="group" aria-label="Вид">
                <button type="button" class="btn btn-ghost btn-icon btn-sm" data-view="grid" aria-label="Сетка" title="Сетка">
                    <i data-feather="grid" aria-hidden="true"></i>
                </button>
                <button type="button" class="btn btn-ghost btn-icon btn-sm" data-view="list" aria-label="Список" title="Список">
                    <i data-feather="list" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        @if ($current !== '')
            <nav class="pathbar" aria-label="Папки">
                <a href="{{ $folderUrl($parent) }}" class="btn btn-ghost btn-icon btn-sm" aria-label="На уровень выше"
                    data-drop-folder="{{ $parent }}">
                    <i data-feather="corner-left-up" aria-hidden="true"></i>
                </a>
                <a href="{{ $folderUrl('') }}" data-drop-folder="">Медиатека</a>
                @foreach (explode('/', $current) as $segment)
                    <span aria-hidden="true">/</span>
                    @if ($loop->last)
                        <span aria-current="page">{{ $segment }}</span>
                    @else
                        @php
                            $path = implode('/', array_slice(explode('/', $current), 0, $loop->iteration));
                        @endphp
                        <a href="{{ $folderUrl($path) }}" data-drop-folder="{{ $path }}">{{ $segment }}</a>
                    @endif
                @endforeach
                @if ($canEdit)
                    <span class="pathbar-actions">
                        <button type="button" class="btn btn-ghost btn-sm" data-rename-folder="{{ $current }}"
                            data-name="{{ $baseName($current) }}">
                            <i data-feather="edit-2" aria-hidden="true"></i> Переименовать
                        </button>
                        <form method="POST" action="{{ route('admin.media.folders.clear') }}"
                            data-confirm="Удалить папку «{{ $baseName($current) }}»? Файлы переместятся на уровень выше."
                            data-confirm-label="Удалить" data-confirm-tone="danger">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="folder" value="{{ $current }}">
                            <button type="submit" class="btn btn-ghost btn-sm btn-ghost-danger">
                                <i data-feather="trash-2" aria-hidden="true"></i> Удалить папку
                            </button>
                        </form>
                    </span>
                @endif
            </nav>
        @endif

        @if ($entries === [] && $media->isEmpty())
            <section class="card">
                <x-admin.ui.empty :title="$bulkFilters ? 'Ничего не найдено' : 'Медиатека пуста'" icon="image">
                    <p class="text-muted">
                        {{ $canUpload ? 'Перетащите файлы сюда или нажмите «Загрузить».' : 'Файлы появятся здесь после загрузки.' }}
                    </p>
                </x-admin.ui.empty>
            </section>
        @else
            @if ($selectable && $media->isNotEmpty())
                <label class="checkbox-label media-select-all">
                    <input type="checkbox" id="check-all">
                    <span>Выбрать все на странице</span>
                </label>
            @endif

            <ul class="media-grid media-library" data-media-items>
                @foreach ($entries as $entry)
                    @php
                        $name = $entry['folder']->name;
                        $total = $entry['total'];
                        $nested = $entry['subfolders'] ? ' Вложенные папки удалятся вместе с ней.' : '';
                    @endphp
                    <li class="media-card media-folder" data-drop-folder="{{ $name }}">
                        <a href="{{ $folderUrl($name) }}" class="media-card-link">
                            <span class="media-card-thumb"><i data-feather="folder" aria-hidden="true"></i></span>
                            <span class="media-card-name">{{ $wholeLibrary ? $name : $baseName($name) }}</span>
                            <span class="media-card-meta">
                                Файлов: {{ $total }} · {{ \App\Support\FileSize::format($entry['size']) }}
                            </span>
                        </a>
                        @if ($canEdit)
                            <div class="media-card-actions">
                                <button type="button" class="btn btn-ghost btn-icon btn-sm" data-rename-folder="{{ $name }}"
                                    data-name="{{ $baseName($name) }}" aria-label="Переименовать папку {{ $baseName($name) }}">
                                    <i data-feather="edit-2" aria-hidden="true"></i>
                                </button>
                                <form method="POST" action="{{ route('admin.media.folders.clear') }}"
                                    data-confirm="Удалить папку «{{ $baseName($name) }}»?{{ $nested }}{{ $total ? ' Файлы переместятся на уровень выше.' : '' }}"
                                    data-confirm-label="Удалить" data-confirm-tone="danger">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="folder" value="{{ $name }}">
                                    <button type="submit" class="btn btn-ghost btn-icon btn-sm btn-ghost-danger"
                                        aria-label="Удалить папку {{ $baseName($name) }}">
                                        <i data-feather="trash-2" aria-hidden="true"></i>
                                    </button>
                                </form>
                            </div>
                        @endif
                    </li>
                @endforeach

                @foreach ($media as $item)
                    @php
                        $title = $item->original_name ?: $item->filename;
                        $type = $item->type?->value ?? 'other';
                        $used = $usages[$item->id] ?? [];
                    @endphp
                    <li class="media-card" data-selectable data-id="{{ $item->id }}"
                        @if ($canEdit) draggable="true" @endif>
                        @if ($selectable)
                            <input type="checkbox" class="row-check media-card-check" value="{{ $item->id }}"
                                aria-label="Выбрать {{ $title }}">
                        @endif
                        <button type="button" class="media-card-thumb" data-open-file="{{ $item->id }}"
                            aria-label="Сведения о файле {{ $title }}">
                            @if ($type === 'image')
                                <img src="{{ $item->thumbUrl() }}" alt="{{ $item->alt }}" loading="lazy" draggable="false"
                                    @if ($item->focal_x !== null) style="object-position: {{ $item->focal_x * 100 }}% {{ $item->focal_y * 100 }}%" @endif>
                            @else
                                <i data-feather="{{ $typeIcons[$type] ?? 'file' }}" aria-hidden="true"></i>
                            @endif
                        </button>
                        <span class="media-card-name" title="{{ $title }}">{{ $title }}</span>
                        <span class="media-card-meta">
                            {{ \App\Support\FileSize::format($item->size) }} ·
                            <x-admin.ui.date :value="$item->created_at" />
                            @if ($wholeLibrary && $item->folder)
                                · {{ $item->folder }}
                            @endif
                        </span>
                        @if ($used)
                            <x-admin.ui.badge tone="info" class="media-card-badge" title="Используется: {{ implode(', ', $used) }}">
                                используется
                            </x-admin.ui.badge>
                        @endif
                        <div class="media-card-actions">
                            @if ($type === 'image')
                                <button type="button" class="btn btn-ghost btn-icon btn-sm" data-lightbox="{{ $item->url() }}"
                                    data-caption="{{ $title }}" aria-label="Открыть изображение {{ $title }}" title="Открыть">
                                    <i data-feather="eye" aria-hidden="true"></i>
                                </button>
                            @else
                                <a href="{{ $item->url() }}" target="_blank" rel="noopener" class="btn btn-ghost btn-icon btn-sm"
                                    aria-label="Открыть {{ $title }} в новой вкладке" title="Открыть в новой вкладке">
                                    <i data-feather="external-link" aria-hidden="true"></i>
                                </a>
                            @endif
                            <button type="button" class="btn btn-ghost btn-icon btn-sm" data-action="copy-text"
                                data-text="{{ url($item->url()) }}" aria-label="Скопировать ссылку на {{ $title }}"
                                title="Скопировать ссылку">
                                <i data-feather="link" aria-hidden="true"></i>
                            </button>
                            @if ($canDelete)
                                <form method="POST" action="{{ route('admin.media.destroy', $item) }}"
                                    data-confirm="Удалить файл «{{ $title }}»? Действие необратимо.{{ $used ? ' Файл используется ('.implode(', ', $used).') — пока он подключён, удалить его нельзя.' : '' }}"
                                    data-confirm-label="Удалить" data-confirm-tone="danger">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-ghost btn-icon btn-sm btn-ghost-danger"
                                        aria-label="Удалить {{ $title }}" title="Удалить">
                                        <i data-feather="trash-2" aria-hidden="true"></i>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>

            @if ($media->total() > 0)
                <x-admin.table.pagination :items="$media" />
            @endif
        @endif

        @if ($selectable)
            <x-admin.ui.bulk-bar :total="$media->total()" :filters="$bulkFilters">
                @if ($canEdit)
                    <button type="button" class="btn btn-secondary btn-sm" data-action="open-modal" data-target="#move-modal">
                        <i data-feather="folder" aria-hidden="true"></i> Переместить
                    </button>
                @endif
                @if ($canDelete)
                    <form method="POST" action="{{ route('admin.media.bulk-destroy') }}" data-bulk-form
                        data-confirm="Удалить выбранные файлы? Используемые будут пропущены. Действие необратимо."
                        data-confirm-label="Удалить" data-confirm-tone="danger">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm">
                            <i data-feather="trash-2" aria-hidden="true"></i> Удалить
                        </button>
                    </form>
                @endif
            </x-admin.ui.bulk-bar>
        @endif

        @include('admin.media.partials.drawer')
    </div>

    <datalist id="media-folders">
        @foreach ($folderNames as $name)
            <option value="{{ $name }}"></option>
        @endforeach
    </datalist>
@endsection

@push('modals')
    @if ($canEdit)
        <x-admin.ui.modal id="move-modal" title="Переместить в папку">
            <form method="POST" action="{{ route('admin.media.bulk-folder') }}" data-bulk-form data-move-form>
                @csrf
                @method('PATCH')
                <div class="modal-body">
                    <x-admin.forms.input name="target" id="move-target" label="Папка" list="media-folders"
                        hint="Вложенная папка — через «/». Пусто — убрать файлы из папок." :show-error="false" />
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-action="close-modal">Отмена</button>
                    <button type="submit" class="btn btn-primary">Переместить</button>
                </div>
            </form>
        </x-admin.ui.modal>

        {{-- Sent by dragging files onto a folder. --}}
        <form method="POST" action="{{ route('admin.media.bulk-folder') }}" data-drop-form hidden>
            @csrf
            @method('PATCH')
            <input type="hidden" name="target">
        </form>

        <x-admin.ui.modal id="new-folder-modal" title="Новая папка" :open="$sent === 'new-folder'">
            <form method="POST" action="{{ route('admin.media.folders.store') }}">
                @csrf
                <input type="hidden" name="_form" value="new-folder">
                <input type="hidden" name="parent" value="{{ $current }}">
                <div class="modal-body">
                    <x-admin.forms.input name="name" id="new-folder-name" label="Название" placeholder="Например, Баннеры"
                        :hint="$current !== '' ? 'Папка появится внутри «'.$baseName($current).'».' : null"
                        :show-error="$sent === 'new-folder'" :remember="$sent === 'new-folder'" required />
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-action="close-modal">Отмена</button>
                    <button type="submit" class="btn btn-primary">Создать</button>
                </div>
            </form>
        </x-admin.ui.modal>

        <x-admin.ui.modal id="rename-folder-modal" title="Переименовать папку" :open="$sent === 'rename-folder'">
            <form method="POST" action="{{ route('admin.media.folders.rename') }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="_form" value="rename-folder">
                <input type="hidden" name="folder" value="{{ $sent === 'rename-folder' ? old('folder') : '' }}" data-rename-path>
                <input type="hidden" name="open" value="{{ $sent === 'rename-folder' ? old('open', '0') : '0' }}" data-rename-open>
                <div class="modal-body">
                    <x-admin.forms.input name="name" id="rename-folder-name" label="Новое название"
                        hint="Если папка с таким названием уже есть, файлы объединятся."
                        :show-error="$sent === 'rename-folder'" :remember="$sent === 'rename-folder'" required />
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-action="close-modal">Отмена</button>
                    <button type="submit" class="btn btn-primary">Сохранить</button>
                </div>
            </form>
        </x-admin.ui.modal>
    @endif

    <div class="modal lightbox" id="lightbox" role="dialog" aria-modal="true" aria-label="Просмотр изображения">
        <figure class="lightbox-content">
            <img src="" alt="">
            <figcaption></figcaption>
        </figure>
        <button type="button" class="lightbox-nav lightbox-prev" aria-label="Предыдущее изображение">
            <i data-feather="chevron-left" aria-hidden="true"></i>
        </button>
        <button type="button" class="lightbox-nav lightbox-next" aria-label="Следующее изображение">
            <i data-feather="chevron-right" aria-hidden="true"></i>
        </button>
        <button type="button" class="lightbox-close" data-action="close-modal" aria-label="Закрыть">
            <i data-feather="x" aria-hidden="true"></i>
        </button>
    </div>
@endpush
