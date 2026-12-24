{{--
    File details. Filled by resources/js/admin/pages/media.js from
    GET admin/media/{id}; "__ID__" in the form addresses becomes the file id.
--}}
<aside class="drawer is-loading" id="media-drawer" aria-labelledby="media-drawer-title" hidden>
    <div class="drawer-panel">
        <div class="drawer-header">
            <div>
                <h2 class="drawer-title" id="media-drawer-title">{{ $canEdit ? 'Редактирование файла' : 'Сведения о файле' }}</h2>
                <p class="text-muted" data-file="name"></p>
            </div>
            <button type="button" class="btn btn-ghost btn-icon btn-sm" data-drawer-close aria-label="Закрыть">
                <i data-feather="x" aria-hidden="true"></i>
            </button>
        </div>

        <div class="drawer-body">
            <div class="drawer-preview" data-preview></div>

            <dl class="details">
                <div><dt>Тип</dt><dd data-file="type"></dd></div>
                <div><dt>Размер</dt><dd data-file="size"></dd></div>
                <div data-row="dimensions"><dt>Разрешение</dt><dd data-file="dimensions"></dd></div>
                <div><dt>Загрузил</dt><dd data-file="creator"></dd></div>
                <div><dt>Загружен</dt><dd data-file="created"></dd></div>
                <div data-row="editor"><dt>Изменил</dt><dd data-file="editor"></dd></div>
                <div><dt>Ссылка</dt><dd class="break-all" data-file="url"></dd></div>
                @unless ($canEdit)
                    <div><dt>Папка</dt><dd data-file="folder"></dd></div>
                    <div><dt>Альтернативный текст</dt><dd data-file="alt"></dd></div>
                @endunless
            </dl>

            <div class="drawer-actions">
                <a class="btn btn-secondary btn-sm" target="_blank" rel="noopener" data-file-link>
                    <i data-feather="external-link" aria-hidden="true"></i> Открыть
                </a>
                <button type="button" class="btn btn-secondary btn-sm" data-action="copy-text" data-copy-url>
                    <i data-feather="link" aria-hidden="true"></i> Копировать ссылку
                </button>
                @if ($canEdit)
                    <button type="button" class="btn btn-secondary btn-sm" data-crop-open data-image-only>
                        <i data-feather="crop" aria-hidden="true"></i> Обрезать
                    </button>
                    <button type="button" class="btn btn-secondary btn-sm" data-focal-open data-image-only>
                        <i data-feather="crosshair" aria-hidden="true"></i> Точка фокуса
                    </button>
                    <label class="btn btn-secondary btn-sm">
                        <i data-feather="refresh-cw" aria-hidden="true"></i> Заменить файл
                        <input type="file" class="sr-only" data-replace-input
                            data-url="{{ route('admin.media.replace', '__ID__') }}">
                    </label>
                @endif
            </div>
            <p class="text-muted" role="status" data-drawer-status></p>

            <div class="alert alert-info" data-places hidden>
                <strong>Где используется</strong>
                <ul data-places-list></ul>
                Пока файл подключён, удалить его нельзя.
            </div>

            @if ($canEdit)
                <form method="POST" data-url="{{ route('admin.media.update', '__ID__') }}" data-meta-form
                    @if ($sent === 'file-meta')
                        data-old="{{ json_encode(['id' => old('_file'), 'original_name' => old('original_name'), 'alt' => old('alt'), 'folder' => old('folder')], JSON_UNESCAPED_UNICODE) }}"
                    @endif>
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="_form" value="file-meta">
                    <input type="hidden" name="_file">
                    <x-admin.forms.input name="original_name" id="file-name" label="Имя файла"
                        hint="Меняется только отображаемое имя, ссылки на файл не изменятся." :show-error="false" required />
                    <x-admin.forms.input name="alt" id="file-alt" label="Альтернативный текст"
                        placeholder="Что изображено" hint="Для экранных дикторов и поисковиков." :show-error="false" />
                    <x-admin.forms.input name="folder" id="file-folder" label="Папка" list="media-folders"
                        placeholder="Без папки" hint="Вложенная папка — через «/», например «Баннеры/2026»."
                        :show-error="false" />
                    <button type="submit" class="btn btn-primary btn-sm">Сохранить</button>
                </form>
            @endif

            @if ($canDelete)
                <form method="POST" data-url="{{ route('admin.media.destroy', '__ID__') }}" data-delete-form
                    data-confirm="Удалить этот файл? Действие необратимо." data-confirm-label="Удалить"
                    data-confirm-tone="danger">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline btn-sm btn-ghost-danger">
                        <i data-feather="trash-2" aria-hidden="true"></i> Удалить файл
                    </button>
                </form>
            @endif
        </div>
    </div>
</aside>

@if ($canEdit)
    @push('modals')
        <x-admin.ui.modal id="crop-modal" title="Обрезать изображение" wide>
            <div class="modal-body">
                <div class="filter-chip-row" role="group" aria-label="Пропорции">
                    <button type="button" class="filter-chip is-active" data-aspect="NaN">Свободно</button>
                    <button type="button" class="filter-chip" data-aspect="1">1:1</button>
                    <button type="button" class="filter-chip" data-aspect="1.7777778">16:9</button>
                    <button type="button" class="filter-chip" data-aspect="1.3333333">4:3</button>
                </div>
                <div class="crop-stage"><img src="" alt="" data-crop-image></div>
                <p class="text-muted">Выделите область и нажмите «Обрезать». Будет создан новый файл, адрес
                    изображения изменится.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-action="close-modal">Отмена</button>
                <button type="button" class="btn btn-primary" data-crop-save
                    data-url="{{ route('admin.media.crop', '__ID__') }}">Обрезать</button>
            </div>
        </x-admin.ui.modal>

        <x-admin.ui.modal id="focal-modal" title="Точка фокуса" wide>
            <form method="POST" data-url="{{ route('admin.media.update', '__ID__') }}" data-focal-form>
                @csrf
                @method('PATCH')
                <input type="hidden" name="focal_x">
                <input type="hidden" name="focal_y">
                <div class="modal-body">
                    <p class="text-muted">Нажмите на главное в кадре: при обрезке карточками и превью эта точка останется
                        видимой.</p>
                    <div class="focal-stage" tabindex="0" role="group" aria-label="Точка фокуса" data-focal-stage>
                        <img src="" alt="" draggable="false">
                        <span class="focal-dot" data-focal-dot hidden></span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-ghost" data-focal-clear>По центру</button>
                    <button type="button" class="btn btn-secondary" data-action="close-modal">Отмена</button>
                    <button type="submit" class="btn btn-primary">Сохранить</button>
                </div>
            </form>
        </x-admin.ui.modal>
    @endpush
@endif
