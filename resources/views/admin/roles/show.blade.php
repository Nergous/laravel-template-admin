@extends('admin.layouts.app')

@section('title', 'Роль '.$role->name)

@php
    $me = auth()->user();
    $granted = $role->permissions->pluck('name')->flip();
    $canDelete = $me->can('roles.delete') && $me->can('delete', $role) && ! $role->is_system && ! $role->users_count;
@endphp

@section('content')
    <x-admin.ui.page-header :title="$role->name" subtitle="Карточка роли"
        :breadcrumbs="['Роли' => route('admin.roles.index')]">
        <button type="button" class="btn btn-secondary" data-action="copy-text"
            data-text="{{ route('admin.roles.show', $role) }}">
            <i data-feather="copy" aria-hidden="true"></i>
            <span class="btn-label">Скопировать ссылку</span>
        </button>
        @if ($canDelete)
            <form method="POST" action="{{ route('admin.roles.destroy', $role) }}"
                data-confirm="Удалить роль «{{ $role->name }}»?" data-confirm-label="Удалить" data-confirm-tone="danger">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger">
                    <i data-feather="trash-2" aria-hidden="true"></i> Удалить
                </button>
            </form>
        @endif
        @if ($me->can('roles.edit') && $me->can('update', $role))
            <a href="{{ route('admin.roles.edit', $role) }}" class="btn btn-primary">
                <i data-feather="edit-2" aria-hidden="true"></i> Редактировать
            </a>
        @endif
    </x-admin.ui.page-header>

    <x-admin.forms.layout>
        <section class="card">
            <div class="profile-head">
                <h2 class="card-title">{{ $role->name }}</h2>
                <x-admin.ui.badge :tone="$role->is_system ? 'info' : 'neutral'">
                    {{ $role->is_system ? 'системная' : 'кастомная' }}
                </x-admin.ui.badge>
            </div>
            <p class="text-muted">{{ $role->description ?: 'Описание не задано' }}</p>
        </section>

        <section class="card">
            <h2 class="card-title">Разрешения · {{ $granted->count() }}</h2>
            @if ($granted->isEmpty())
                <p class="text-muted">Разрешений пока нет.</p>
            @else
                <div class="permission-groups">
                    @foreach ($groups as $group)
                        @php($items = collect($group['permissions'])->filter(fn ($permission) => $granted->has($permission['name'])))
                        @if ($items->isNotEmpty())
                            <div class="permission-group">
                                <h3 class="permission-group-title">{{ $group['label'] }}</h3>
                                <div class="badge-list">
                                    @foreach ($items as $permission)
                                        <x-admin.ui.badge title="{{ $permission['label'] }}">{{ $permission['name'] }}</x-admin.ui.badge>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif
        </section>

        <x-slot:aside>
            <x-admin.forms.record-meta :model="$role">
                <div>
                    <dt>Пользователей</dt>
                    <dd>
                        @can('users.view')
                            <a href="{{ route('admin.users.index', ['role' => $role->name]) }}">{{ $role->users_count }}</a>
                        @else
                            {{ $role->users_count }}
                        @endcan
                    </dd>
                </div>
            </x-admin.forms.record-meta>
        </x-slot:aside>
    </x-admin.forms.layout>
@endsection
