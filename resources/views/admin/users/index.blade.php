@extends('admin.layouts.app')

@section('title', 'Пользователи')

@php
    $me = auth()->user();
    $canDelete = $me->can('users.delete');
    $canEdit = $me->can('users.edit');
    $selectable = $canDelete || $canEdit;
    $roleOptions = [\App\Models\User::WITHOUT_ROLES => 'Без роли'] + $roles;
    $filters = request()->only('search', 'role', 'status');
@endphp

@section('content')
    <x-admin.ui.page-header title="Пользователи" :subtitle="'Учётных записей: '.$users->total()">
        @if ($trashedCount > 0 && $canDelete)
            <a href="{{ route('admin.users.trashed') }}" class="btn btn-secondary">
                <i data-feather="trash-2" aria-hidden="true"></i>
                <span class="btn-label">Корзина · {{ $trashedCount }}</span>
            </a>
        @endif
        @if ($me->can('users.export') && $users->total() > 0)
            <x-admin.ui.export :action="route('admin.users.export')" :columns="$exportColumns"
                :query="$filters + ['sort' => $currentSort, 'direction' => $currentDirection]" />
        @endif
        @can('users.create')
            <a href="{{ route('admin.users.create') }}" class="btn btn-primary" data-hotkey-create>
                <i data-feather="plus" aria-hidden="true"></i> Добавить
            </a>
        @endcan
    </x-admin.ui.page-header>

    <x-admin.filters.filters :action="route('admin.users.index')">
        <x-admin.filters.search placeholder="Поиск по имени или email…" />
        <x-admin.filters.multi name="role" label="Все роли" :options="$roleOptions" />
        <x-admin.filters.select name="status" empty="Все статусы"
            :options="['active' => 'Активные', 'blocked' => 'Заблокированные']" />
    </x-admin.filters.filters>

    <x-admin.table.table :items="$users" key="users" empty-text="Пользователи не найдены" empty-icon="users">
        <x-slot:thead>
            @if ($selectable)
                <th class="col-check">
                    <input type="checkbox" id="check-all" aria-label="Выбрать все на странице">
                </th>
            @endif
            <th>
                <x-admin.filters.sort-link field="name" label="Пользователь" :current="$currentSort"
                    :direction="$currentDirection" />
            </th>
            <th data-col="email">Email</th>
            <th data-col="roles">Роли</th>
            <th data-col="last_login_at">
                <x-admin.filters.sort-link field="last_login_at" label="Последний вход" :current="$currentSort"
                    :direction="$currentDirection" />
            </th>
            <th data-col="created_at">
                <x-admin.filters.sort-link field="created_at" label="Добавлен" :current="$currentSort"
                    :direction="$currentDirection" />
            </th>
            <th class="col-actions">Действия</th>
        </x-slot:thead>

        @foreach ($users as $user)
            @php($manageable = $me->can('update', $user))
            <tr data-row-url="{{ route('admin.users.show', $user) }}">
                @if ($selectable)
                    <td class="col-check">
                        <input type="checkbox" class="row-check" value="{{ $user->id }}"
                            aria-label="Выбрать пользователя {{ $user->name }}">
                    </td>
                @endif
                <td data-label="Пользователь">
                    <div class="cell-title">
                        <x-admin.ui.avatar :name="$user->name" />
                        <a href="{{ route('admin.users.show', $user) }}" class="cell-title-link">{{ $user->name }}</a>
                        @unless ($user->is_active)
                            <x-admin.ui.badge tone="danger">Заблокирован</x-admin.ui.badge>
                        @endunless
                    </div>
                </td>
                <td data-label="Email">{{ $user->email }}</td>
                <td data-label="Роли">
                    <div class="badge-list">
                        @forelse ($user->roles as $role)
                            <x-admin.ui.badge>{{ $role->name }}</x-admin.ui.badge>
                        @empty
                            <span class="text-muted">—</span>
                        @endforelse
                    </div>
                </td>
                <td data-label="Последний вход">
                    <x-admin.ui.date :value="$user->last_login_at" empty="никогда" />
                </td>
                <td data-label="Добавлен">
                    <x-admin.ui.date :value="$user->created_at" />
                </td>
                <td class="col-actions">
                    <div class="row-actions">
                        <a href="{{ route('admin.users.show', $user) }}" class="btn btn-ghost btn-icon btn-sm"
                            aria-label="Открыть {{ $user->name }}" title="Открыть">
                            <i data-feather="eye" aria-hidden="true"></i>
                        </a>
                        @if ($canEdit && $manageable)
                            <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-ghost btn-icon btn-sm"
                                aria-label="Редактировать {{ $user->name }}" title="Редактировать">
                                <i data-feather="edit-2" aria-hidden="true"></i>
                            </a>
                        @endif
                        @if ($canDelete && $manageable && ! $me->is($user))
                            <button type="button" class="btn btn-ghost btn-icon btn-sm btn-ghost-danger"
                                data-action="open-modal" data-target="#delete-user-modal"
                                data-url="{{ route('admin.users.destroy', $user) }}" data-name="{{ $user->name }}"
                                aria-label="Удалить {{ $user->name }}" title="Удалить">
                                <i data-feather="trash-2" aria-hidden="true"></i>
                            </button>
                        @endif
                    </div>
                </td>
            </tr>
        @endforeach
    </x-admin.table.table>

    @if ($selectable)
        <x-admin.ui.bulk-bar :total="$users->total()" :filters="$filters">
            @if ($canEdit)
                <button type="button" class="btn btn-secondary btn-sm" data-action="open-modal" data-target="#block-modal">
                    <i data-feather="lock" aria-hidden="true"></i> Заблокировать
                </button>
                <form method="POST" action="{{ route('admin.users.bulk-status') }}" data-bulk-form
                    data-confirm="Разблокировать выбранных пользователей?" data-confirm-label="Разблокировать">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="active" value="1">
                    <button type="submit" class="btn btn-secondary btn-sm">
                        <i data-feather="unlock" aria-hidden="true"></i> Разблокировать
                    </button>
                </form>
            @endif
            @if ($canDelete)
                <button type="button" class="btn btn-danger btn-sm" data-action="open-modal"
                    data-target="#bulk-delete-modal">
                    <i data-feather="trash-2" aria-hidden="true"></i> В корзину
                </button>
            @endif
        </x-admin.ui.bulk-bar>
    @endif
@endsection

@push('modals')
    @if ($canDelete)
        <x-admin.ui.delete-user-modal />

        <x-admin.ui.modal id="bulk-delete-modal" title="Удалить выбранных?">
            <form method="POST" action="{{ route('admin.users.bulk-destroy') }}" data-bulk-form>
                @csrf
                @method('DELETE')
                <div class="modal-body">
                    <p>Выбрано пользователей: <strong data-bulk-number></strong>. Они переместятся в корзину.</p>
                    <label class="checkbox-label">
                        <input type="checkbox" name="force" value="1">
                        <span>Удалить навсегда, без восстановления</span>
                    </label>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-action="close-modal">Отмена</button>
                    <button type="submit" class="btn btn-danger">Удалить</button>
                </div>
            </form>
        </x-admin.ui.modal>
    @endif

    @if ($canEdit)
        <x-admin.ui.modal id="block-modal" title="Заблокировать">
            <form method="POST" action="{{ route('admin.users.bulk-status') }}" data-bulk-form>
                @csrf
                @method('PATCH')
                <input type="hidden" name="active" value="0">
                <div class="modal-body">
                    <p>Выбрано пользователей: <strong data-bulk-number></strong>. Они не смогут войти в панель.</p>
                    <x-admin.forms.input name="reason" label="Причина блокировки" maxlength="255"
                        placeholder="Например: увольнение" hint="Пользователь увидит её при попытке входа." />
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-action="close-modal">Отмена</button>
                    <button type="submit" class="btn btn-danger">Заблокировать</button>
                </div>
            </form>
        </x-admin.ui.modal>
    @endif
@endpush
