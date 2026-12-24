@extends('admin.layouts.app')

@section('title', $user->name)

@php
    $me = auth()->user();
    $manageable = $me->can('update', $user);
    $canDelete = $me->can('users.delete') && $manageable && ! $isSelf;
@endphp

@section('content')
    <x-admin.ui.page-header :title="$user->name" subtitle="Карточка пользователя"
        :breadcrumbs="['Пользователи' => route('admin.users.index')]">
        <button type="button" class="btn btn-secondary" data-action="copy-text"
            data-text="{{ route('admin.users.show', $user) }}">
            <i data-feather="copy" aria-hidden="true"></i>
            <span class="btn-label">Скопировать ссылку</span>
        </button>
        @if ($canDelete)
            <button type="button" class="btn btn-danger" data-action="open-modal" data-target="#delete-user-modal"
                data-url="{{ route('admin.users.destroy', $user) }}" data-name="{{ $user->name }}">
                <i data-feather="trash-2" aria-hidden="true"></i> Удалить
            </button>
        @endif
        @if ($me->can('users.edit') && $manageable)
            <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-primary">
                <i data-feather="edit-2" aria-hidden="true"></i> Редактировать
            </a>
        @endif
    </x-admin.ui.page-header>

    <x-admin.forms.layout>
        <section class="card">
            <div class="profile-head">
                <x-admin.ui.avatar :name="$user->name" class="avatar-lg" />
                <div>
                    <h2 class="card-title">{{ $user->name }}</h2>
                    <p class="text-muted">{{ $user->email }}</p>
                </div>
                @unless ($user->is_active)
                    <x-admin.ui.badge tone="danger">Заблокирован</x-admin.ui.badge>
                @endunless
            </div>
            @unless ($user->is_active)
                <p><strong>Причина блокировки:</strong> {{ $user->blocked_reason ?: 'не указана' }}</p>
            @endunless
        </section>

        <section class="card">
            <h2 class="card-title">Роли</h2>
            <div class="badge-list">
                @forelse ($user->roles as $role)
                    @can('roles.view')
                        <a href="{{ route('admin.roles.show', $role) }}"><x-admin.ui.badge tone="primary">{{ $role->name }}</x-admin.ui.badge></a>
                    @else
                        <x-admin.ui.badge tone="primary">{{ $role->name }}</x-admin.ui.badge>
                    @endcan
                @empty
                    <span class="text-muted">Роли не назначены</span>
                @endforelse
            </div>
        </section>

        @if ($activityLinks)
            <section class="card">
                <div class="dashboard-panel-header">
                    <h2 class="card-title">Последние действия</h2>
                    <span>
                        <a href="{{ $activityLinks['byUser'] }}" class="dashboard-panel-link">Действия пользователя</a>
                        ·
                        <a href="{{ $activityLinks['aboutUser'] }}" class="dashboard-panel-link">Изменения записи</a>
                    </span>
                </div>
                @if ($activity)
                    <ul class="dashboard-activity-list">
                        @foreach ($activity as $entry)
                            <x-admin.activity.item :entry="$entry" />
                        @endforeach
                    </ul>
                @else
                    <p class="dashboard-panel-empty">Записей пока нет.</p>
                @endif
            </section>
        @endif

        <x-slot:aside>
            <x-admin.forms.record-meta :model="$user">
                <div><dt>Email</dt><dd>{{ $user->email }}</dd></div>
                <div>
                    <dt>Последний вход</dt>
                    <dd><x-admin.ui.date :value="$user->last_login_at" format="d.m.Y H:i" empty="никогда" /></dd>
                </div>
            </x-admin.forms.record-meta>
        </x-slot:aside>
    </x-admin.forms.layout>
@endsection

@push('modals')
    @if ($canDelete)
        <x-admin.ui.delete-user-modal />
    @endif
@endpush
