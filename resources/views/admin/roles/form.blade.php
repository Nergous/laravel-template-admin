@extends('admin.layouts.app')

@php
    $title = $role ? 'Редактировать роль '.$role->name : 'Новая роль';
    $breadcrumbs = ['Роли' => route('admin.roles.index')];
    if ($role) {
        $breadcrumbs[$role->name] = route('admin.roles.show', $role);
    }
    $picked = (array) old('permissions', $role?->permissions->pluck('name')->all() ?? []);
@endphp

@section('title', $title)

@section('content')
    <x-admin.ui.page-header :title="$title" :breadcrumbs="$breadcrumbs" />

    <form method="POST" action="{{ $role ? route('admin.roles.update', $role) : route('admin.roles.store') }}"
        data-main-form @if ($errors->any()) data-unsaved @endif novalidate>
        @csrf
        @if ($role)
            @method('PUT')
        @endif

        <x-admin.forms.layout>
            <section class="card form-card">
                <x-admin.forms.input name="name" label="Название роли" :value="$role?->name" placeholder="например, editor"
                    required :readonly="(bool) $role?->is_system"
                    :hint="$role?->is_system ? 'Системную роль переименовать нельзя' : 'Латинские буквы, цифры и символы . _ -'" />
                <x-admin.forms.textarea name="description" label="Описание" rows="2" :value="$role?->description"
                    placeholder="например, создание и редактирование контента" />
            </section>

            <section class="card form-card">
                <h2 class="card-title">Разрешения</h2>
                {{-- Keeps "permissions" in the request when every box is off. --}}
                <input type="hidden" name="permissions" value="">
                @error('permissions.*')
                    <span class="error-message">{{ $message }}</span>
                @enderror

                <div class="permission-groups">
                    @foreach ($groups as $group)
                        <fieldset class="permission-group" data-check-group>
                            <legend>
                                <label class="checkbox-label">
                                    <input type="checkbox" data-check-group-all>
                                    <span>{{ $group['label'] }}</span>
                                </label>
                            </legend>
                            @foreach ($group['permissions'] as $permission)
                                <label class="checkbox-label">
                                    <input type="checkbox" name="permissions[]" value="{{ $permission['name'] }}"
                                        @checked(in_array($permission['name'], $picked, true))>
                                    <span>{{ $permission['label'] }} <code>{{ $permission['name'] }}</code></span>
                                </label>
                            @endforeach
                        </fieldset>
                    @endforeach
                </div>
            </section>

            @if ($role)
                <x-slot:aside>
                    <x-admin.forms.record-meta :model="$role">
                        <div><dt>Пользователей</dt><dd>{{ $role->users_count }}</dd></div>
                    </x-admin.forms.record-meta>
                </x-slot:aside>
            @endif
        </x-admin.forms.layout>

        <x-admin.forms.form-actions :submit-label="$role ? 'Сохранить изменения' : 'Создать роль'"
            :cancel-url="$role ? route('admin.roles.show', $role) : route('admin.roles.index')" />
    </form>
@endsection
