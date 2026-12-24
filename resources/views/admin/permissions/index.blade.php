@extends('admin.layouts.app')

@section('title', 'Разрешения')

@php
    $me = auth()->user();
    $canEdit = $me->can('permissions.edit');
    // A locked column: the superadmin role, or a role only an administrator manages.
    $columns = $roles->map(function ($role) use ($me, $canEdit, $lockedIds) {
        $locked = in_array($role->id, $lockedIds, true);
        $manageable = ! $locked && $me->can('update', $role);

        return [
            'role' => $role,
            'locked' => $locked,
            'editable' => $canEdit && $manageable,
            'granted' => $role->permissions->pluck('name')->flip(),
        ];
    });
    $editable = $columns->where('editable', true)->count();
@endphp

@section('content')
    <x-admin.ui.page-header title="Разрешения" subtitle="Матрица доступа · ресурс.действие" />

    <div class="filters">
        <div class="filters-form">
            <div class="filters-search">
                <i data-feather="search" aria-hidden="true"></i>
                <input type="search" id="permission-search" placeholder="Найти разрешение…" aria-label="Поиск разрешений"
                    autocomplete="off">
            </div>
        </div>
    </div>

    <div class="card card-table" data-permission-matrix data-toggle-url="{{ route('admin.permissions.toggle') }}"
        data-bulk-url="{{ route('admin.permissions.toggle-many') }}">
        <div class="table-scroll">
            <table class="table matrix">
                <thead>
                    <tr>
                        <th scope="col">Разрешение</th>
                        @foreach ($columns as $column)
                            <th scope="col" @class(['matrix-role', 'is-locked' => ! $column['editable']])
                                @if ($column['locked']) title="Права роли суперадминистратора не редактируются"
                                @elseif ($canEdit && ! $column['editable']) title="Этой ролью может управлять только администратор" @endif>
                                {{ $column['role']->name }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                @foreach ($groups as $group)
                    <tbody data-matrix-group="{{ mb_strtolower($group['label']) }}">
                        <tr class="matrix-group">
                            <th scope="row">
                                {{ $group['label'] }} <code>{{ $group['resource'] }}</code>
                            </th>
                            @foreach ($columns as $column)
                                <td>
                                    @if ($column['editable'])
                                        <input type="checkbox" data-group-toggle data-role="{{ $column['role']->id }}"
                                            aria-label="{{ $column['role']->name }}: вся группа «{{ $group['label'] }}»">
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                        @foreach ($group['permissions'] as $permission)
                            <tr data-matrix-row="{{ mb_strtolower($permission['name'].' '.$permission['label']) }}">
                                <th scope="row">
                                    <span class="matrix-perm">
                                        <span>
                                            <code>{{ $permission['name'] }}</code>
                                            <span class="text-muted">{{ $permission['label'] }}</span>
                                        </span>
                                        @if ($editable > 1)
                                            <button type="button" class="btn btn-ghost btn-icon btn-sm" data-row-toggle
                                                title="Выдать или снять у всех ролей"
                                                aria-label="Выдать или снять «{{ $permission['name'] }}» у всех ролей">
                                                <i data-feather="check-square" aria-hidden="true"></i>
                                            </button>
                                        @endif
                                    </span>
                                </th>
                                @foreach ($columns as $column)
                                    <td>
                                        <input type="checkbox" data-cell data-role="{{ $column['role']->id }}"
                                            value="{{ $permission['name'] }}"
                                            @checked($column['locked'] || $column['granted']->has($permission['name']))
                                            @disabled(! $column['editable'])
                                            aria-label="{{ $column['role']->name }}: {{ $permission['name'] }}">
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                @endforeach
            </table>
        </div>
        <p class="matrix-empty text-muted" data-matrix-empty hidden>Ничего не найдено.</p>
    </div>

    <p class="text-muted matrix-note">
        Колонка «{{ $superadminRole }}» — роль суперадминистратора: её права всегда включены и не редактируются.
        @unless ($canEdit)
            У вас доступ только на просмотр матрицы.
        @endunless
    </p>
@endsection
