@extends('admin.layouts.app')

@section('title', 'Корзина пользователей')

@php($me = auth()->user())

@section('content')
    <x-admin.ui.page-header title="Корзина пользователей" :subtitle="'Удалённых: '.$users->total()"
        :breadcrumbs="['Пользователи' => route('admin.users.index')]" />

    <x-admin.filters.filters :action="route('admin.users.trashed')">
        <x-admin.filters.search placeholder="Поиск по имени или email…" />
    </x-admin.filters.filters>

    <x-admin.table.table :items="$users" empty-text="Корзина пуста" empty-icon="trash-2">
        <x-slot:thead>
            <th class="col-check">
                <input type="checkbox" id="check-all" aria-label="Выбрать все на странице">
            </th>
            <th>
                <x-admin.filters.sort-link field="name" label="Имя" :current="$currentSort" :direction="$currentDirection" />
            </th>
            <th>Email</th>
            <th>
                <x-admin.filters.sort-link field="deleted_at" label="Удалён" :current="$currentSort"
                    :direction="$currentDirection" />
            </th>
            <th class="col-actions">Действия</th>
        </x-slot:thead>

        @foreach ($users as $user)
            @php($manageable = $me->can('restore', $user))
            <tr>
                <td class="col-check">
                    @if ($manageable)
                        <input type="checkbox" class="row-check" value="{{ $user->id }}"
                            aria-label="Выбрать пользователя {{ $user->name }}">
                    @endif
                </td>
                <td data-label="Имя">
                    <div class="cell-title">
                        <x-admin.ui.avatar :name="$user->name" />
                        <span>{{ $user->name }}</span>
                    </div>
                </td>
                <td data-label="Email">{{ $user->email }}</td>
                <td data-label="Удалён"><x-admin.ui.date :value="$user->deleted_at" format="d.m.Y H:i" /></td>
                <td class="col-actions">
                    @if ($manageable)
                        <div class="row-actions">
                            <form method="POST" action="{{ route('admin.users.restore', $user) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-ghost btn-sm">
                                    <i data-feather="rotate-ccw" aria-hidden="true"></i> Восстановить
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.users.force-delete', $user) }}"
                                data-confirm="Безвозвратно удалить пользователя «{{ $user->name }}»?"
                                data-confirm-label="Удалить навсегда" data-confirm-tone="danger">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-ghost btn-icon btn-sm btn-ghost-danger"
                                    aria-label="Удалить {{ $user->name }} навсегда" title="Удалить навсегда">
                                    <i data-feather="trash-2" aria-hidden="true"></i>
                                </button>
                            </form>
                        </div>
                    @else
                        <span class="text-muted">Нет прав</span>
                    @endif
                </td>
            </tr>
        @endforeach
    </x-admin.table.table>

    <x-admin.ui.bulk-bar :total="$users->total()" :filters="request()->only('search')">
        <form method="POST" action="{{ route('admin.users.bulk-restore') }}" data-bulk-form>
            @csrf
            <button type="submit" class="btn btn-secondary btn-sm">
                <i data-feather="rotate-ccw" aria-hidden="true"></i> Восстановить
            </button>
        </form>
        <form method="POST" action="{{ route('admin.users.bulk-force-delete') }}" data-bulk-form
            data-confirm="Безвозвратно удалить выбранных пользователей? Действие необратимо."
            data-confirm-label="Удалить навсегда" data-confirm-tone="danger">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger btn-sm">
                <i data-feather="trash-2" aria-hidden="true"></i> Удалить навсегда
            </button>
        </form>
    </x-admin.ui.bulk-bar>
@endsection
