@extends('admin.layouts.app')

@php
    $title = $user ? 'Редактировать: '.$user->name : 'Новый пользователь';
    $breadcrumbs = ['Пользователи' => route('admin.users.index')];
    if ($user) {
        $breadcrumbs[$user->name] = route('admin.users.show', $user);
    }
    $assigned = old('roles', $user?->roles->pluck('name')->all() ?? []);
    $active = (bool) old('is_active', $user?->is_active ?? true);
@endphp

@section('title', $title)

@section('content')
    <x-admin.ui.page-header :title="$title" :subtitle="$user?->email ?? 'Учётная запись и роли'" :breadcrumbs="$breadcrumbs" />

    <form method="POST" action="{{ $user ? route('admin.users.update', $user) : route('admin.users.store') }}"
        data-main-form @if ($errors->any()) data-unsaved @endif novalidate>
        @csrf
        @if ($user)
            @method('PUT')
        @endif

        <x-admin.forms.layout>
            <section class="card form-card">
                <x-admin.forms.input name="name" label="Имя" :value="$user?->name" placeholder="Иван Петров" required
                    :autofocus="! $user" />
                <x-admin.forms.input name="email" label="Email" type="email" :value="$user?->email"
                    placeholder="name@example.com" autocomplete="off" required />

                <x-admin.forms.field name="password" label="Пароль" :required="! $user"
                    :hint="($user ? 'Оставьте пустым, чтобы не менять. ' : '').'Минимум 15 символов: заглавные и строчные буквы, цифры и спецсимволы.'">
                    <div class="input-group">
                        <input type="password" name="password" id="password" autocomplete="new-password"
                            @required(! $user) @error('password') aria-invalid="true" @enderror>
                        <button type="button" class="btn btn-secondary" data-action="generate-password"
                            data-target="#password">
                            <i data-feather="zap" aria-hidden="true"></i> Сгенерировать
                        </button>
                    </div>
                </x-admin.forms.field>

                <x-admin.forms.toggle name="is_active" label="Учётная запись активна" :checked="$active"
                    :hint="$isSelf ? 'Свою учётную запись заблокировать нельзя' : 'Заблокированный пользователь не сможет войти'"
                    :disabled="$isSelf" id="is_active" />

                <div data-visible-unchecked="is_active" @if ($active) hidden @endif>
                    <x-admin.forms.input name="blocked_reason" label="Причина блокировки" :value="$user?->blocked_reason"
                        maxlength="255" placeholder="Например: увольнение, подозрительная активность"
                        hint="Пользователь увидит её при попытке входа." />
                </div>

                <x-admin.forms.field name="roles" label="Роли" for="roles">
                    <input type="hidden" name="roles" value="">
                    <div class="choice-grid" role="group" aria-label="Роли">
                        @foreach ($allRoles as $role)
                            <label class="choice-card">
                                <input type="checkbox" name="roles[]" value="{{ $role->name }}"
                                    @checked(in_array($role->name, (array) $assigned, true))>
                                <span class="choice-card-text">
                                    <b>{{ $role->name }}</b>
                                    @if ($role->description)
                                        <span>{{ $role->description }}</span>
                                    @endif
                                </span>
                            </label>
                        @endforeach
                    </div>
                </x-admin.forms.field>
            </section>

            @if ($user)
                <x-slot:aside>
                    <x-admin.forms.record-meta :model="$user">
                        <div>
                            <dt>Последний вход</dt>
                            <dd><x-admin.ui.date :value="$user->last_login_at" format="d.m.Y H:i" empty="никогда" /></dd>
                        </div>
                    </x-admin.forms.record-meta>
                </x-slot:aside>
            @endif
        </x-admin.forms.layout>

        <x-admin.forms.form-actions :submit-label="$user ? 'Сохранить изменения' : 'Создать пользователя'"
            :cancel-url="$user ? route('admin.users.show', $user) : route('admin.users.index')">
            @if ($user && ! $isSelf && auth()->user()->can('users.delete'))
                <button type="button" class="btn btn-ghost btn-ghost-danger" data-action="open-modal"
                    data-target="#delete-user-modal" data-url="{{ route('admin.users.destroy', $user) }}"
                    data-name="{{ $user->name }}">
                    <i data-feather="trash-2" aria-hidden="true"></i> Удалить
                </button>
            @endif
        </x-admin.forms.form-actions>
    </form>
@endsection

@push('modals')
    @if ($user && ! $isSelf && auth()->user()->can('users.delete'))
        <x-admin.ui.delete-user-modal />
    @endif
@endpush
