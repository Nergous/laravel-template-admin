@extends('admin.layouts.app')

@section('title', 'Роли')

@php($me = auth()->user())

@section('content')
    <x-admin.ui.page-header title="Роли" :subtitle="'Ролей: '.$roles->total()">
        @can('roles.create')
            <a href="{{ route('admin.roles.create') }}" class="btn btn-primary" data-hotkey-create>
                <i data-feather="plus" aria-hidden="true"></i> Добавить
            </a>
        @endcan
    </x-admin.ui.page-header>

    <x-admin.filters.filters :action="route('admin.roles.index')">
        <x-admin.filters.search placeholder="Поиск по названию или описанию…" />
    </x-admin.filters.filters>

    <x-admin.table.table :items="$roles" key="roles" empty-text="Роли не найдены" empty-icon="shield">
        <x-slot:thead>
            <th>
                <x-admin.filters.sort-link field="name" label="Роль" :current="$currentSort" :direction="$currentDirection" />
            </th>
            <th data-col="description">Описание</th>
            <th data-col="permissions">
                <x-admin.filters.sort-link field="permissions_count" label="Разрешения" :current="$currentSort"
                    :direction="$currentDirection" />
            </th>
            <th data-col="users">
                <x-admin.filters.sort-link field="users_count" label="Пользователи" :current="$currentSort"
                    :direction="$currentDirection" />
            </th>
            <th data-col="created_at">
                <x-admin.filters.sort-link field="created_at" label="Создана" :current="$currentSort"
                    :direction="$currentDirection" />
            </th>
            <th class="col-actions">Действия</th>
        </x-slot:thead>

        @foreach ($roles as $role)
            <tr data-row-url="{{ route('admin.roles.show', $role) }}">
                <td data-label="Роль">
                    <div class="cell-title">
                        <a href="{{ route('admin.roles.show', $role) }}" class="cell-title-link">{{ $role->name }}</a>
                        @if ($role->is_system)
                            <x-admin.ui.badge tone="info">системная</x-admin.ui.badge>
                        @endif
                    </div>
                </td>
                <td data-label="Описание">{{ $role->description ?: '—' }}</td>
                <td data-label="Разрешения">{{ $role->permissions_count }} из {{ $permissionsTotal }}</td>
                <td data-label="Пользователи">
                    @can('users.view')
                        <a href="{{ route('admin.users.index', ['role' => $role->name]) }}">{{ $role->users_count }}</a>
                    @else
                        {{ $role->users_count }}
                    @endcan
                </td>
                <td data-label="Создана"><x-admin.ui.date :value="$role->created_at" /></td>
                <td class="col-actions">
                    <div class="row-actions">
                        <a href="{{ route('admin.roles.show', $role) }}" class="btn btn-ghost btn-icon btn-sm"
                            aria-label="Открыть роль {{ $role->name }}" title="Открыть">
                            <i data-feather="eye" aria-hidden="true"></i>
                        </a>
                        @if ($me->can('roles.edit') && $me->can('update', $role))
                            <a href="{{ route('admin.roles.edit', $role) }}" class="btn btn-ghost btn-icon btn-sm"
                                aria-label="Редактировать роль {{ $role->name }}" title="Редактировать">
                                <i data-feather="edit-2" aria-hidden="true"></i>
                            </a>
                        @endif
                        @if ($me->can('roles.delete') && $me->can('delete', $role) && ! $role->is_system && ! $role->users_count)
                            <form method="POST" action="{{ route('admin.roles.destroy', $role) }}"
                                data-confirm="Удалить роль «{{ $role->name }}»?" data-confirm-label="Удалить"
                                data-confirm-tone="danger">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-ghost btn-icon btn-sm btn-ghost-danger"
                                    aria-label="Удалить роль {{ $role->name }}" title="Удалить">
                                    <i data-feather="trash-2" aria-hidden="true"></i>
                                </button>
                            </form>
                        @endif
                    </div>
                </td>
            </tr>
        @endforeach
    </x-admin.table.table>
@endsection
