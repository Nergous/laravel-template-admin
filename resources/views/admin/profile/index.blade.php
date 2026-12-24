@extends('admin.layouts.app')

@section('title', 'Мой профиль')

@php
    // Several forms share field names: errors are shown in the form that was sent.
    $sent = old('_form');
    $email = old('email', $profile->email);
@endphp

@section('content')
    <x-admin.ui.page-header title="Мой профиль" subtitle="Учётная запись и безопасность" />

    <div class="profile-grid">
        <section class="card form-card">
            <h2 class="card-title">Профиль</h2>
            <form method="POST" action="{{ route('admin.profile.update') }}" data-guard-unsaved
                @if ($sent === 'profile' && $errors->any()) data-unsaved @endif novalidate>
                @csrf
                @method('PUT')
                <input type="hidden" name="_form" value="profile">
                <x-admin.forms.input name="name" label="Имя" :value="$profile->name" autocomplete="name" required />
                <x-admin.forms.input name="email" label="Email" type="email" :value="$profile->email"
                    autocomplete="email" data-original="{{ $profile->email }}" required />
                {{-- The server asks for the current password only when the email changes. --}}
                <div data-visible-changed="email" @if ($email === $profile->email) hidden @endif>
                    <x-admin.forms.input name="current_password" id="profile-current-password" label="Текущий пароль"
                        type="password" autocomplete="current-password" :show-error="$sent === 'profile'" />
                </div>
                <div class="form-card-actions">
                    <span class="text-muted">
                        Последний вход: <x-admin.ui.date :value="$profile->last_login_at" format="d.m.Y H:i" />
                    </span>
                    <button type="submit" class="btn btn-primary">Сохранить</button>
                </div>
            </form>
        </section>

        <section class="card form-card">
            <h2 class="card-title">Пароль</h2>
            <form method="POST" action="{{ route('admin.profile.password') }}" data-guard-unsaved novalidate>
                @csrf
                @method('PUT')
                <input type="hidden" name="_form" value="password">
                <x-admin.forms.input name="current_password" label="Текущий пароль" type="password"
                    autocomplete="current-password" :show-error="$sent === 'password'" required />
                <x-admin.forms.input name="password" label="Новый пароль" type="password" autocomplete="new-password"
                    hint="Минимум 15 символов: заглавные и строчные буквы, цифры и спецсимволы."
                    :show-error="$sent === 'password'" required />
                <x-admin.forms.input name="password_confirmation" label="Повторите новый пароль" type="password"
                    autocomplete="new-password" required />
                <div class="form-card-actions">
                    <span class="text-muted">Остальные сеансы завершатся после смены пароля.</span>
                    <button type="submit" class="btn btn-primary">Сменить пароль</button>
                </div>
            </form>
        </section>

        <section class="card profile-sessions">
            <div class="dashboard-panel-header">
                <h2 class="card-title">Сеансы</h2>
                <button type="button" class="btn btn-secondary" data-action="open-modal" data-target="#logout-others-modal">
                    <i data-feather="log-out" aria-hidden="true"></i> Выйти на других устройствах
                </button>
            </div>

            @if ($sessionsSupported && $sessions)
                <ul class="session-list">
                    @foreach ($sessions as $session)
                        @php
                            $agent = (string) $session['agent'];
                            $browser = match (true) {
                                $agent === '' => 'Неизвестное устройство',
                                str_contains($agent, 'Edg/') => 'Edge',
                                str_contains($agent, 'OPR/') => 'Opera',
                                str_contains($agent, 'Firefox/') => 'Firefox',
                                str_contains($agent, 'Chrome/') => 'Chrome',
                                str_contains($agent, 'Safari/') => 'Safari',
                                default => 'Браузер',
                            };
                            $os = match (true) {
                                str_contains($agent, 'Windows') => 'Windows',
                                str_contains($agent, 'Android') => 'Android',
                                str_contains($agent, 'iPhone'), str_contains($agent, 'iPad') => 'iOS',
                                str_contains($agent, 'Mac OS') => 'macOS',
                                str_contains($agent, 'Linux') => 'Linux',
                                default => null,
                            };
                        @endphp
                        <li class="session-row">
                            <div>
                                <b>{{ $os ? $browser.' · '.$os : $browser }}</b>
                                <span class="text-muted">
                                    {{ $session['ip'] ?: 'IP неизвестен' }} ·
                                    {{ \Illuminate\Support\Carbon::parse($session['last_active_at'])->diffForHumans() }}
                                </span>
                            </div>
                            @if ($session['current'])
                                <x-admin.ui.badge tone="success">Текущий</x-admin.ui.badge>
                            @else
                                <form method="POST" action="{{ route('admin.profile.sessions.destroy', $session['key']) }}"
                                    data-confirm="Устройство выйдет из панели при следующем запросе."
                                    data-confirm-title="Завершить сеанс" data-confirm-label="Завершить"
                                    data-confirm-tone="danger">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-ghost btn-sm btn-ghost-danger">Завершить</button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @else
                <x-admin.ui.empty title="Список сеансов недоступен" icon="lock">
                    <p class="text-muted">Он работает с SESSION_DRIVER=database. Кнопка выше всё равно завершает остальные
                        сеансы.</p>
                </x-admin.ui.empty>
            @endif
        </section>
    </div>
@endsection

@push('modals')
    <x-admin.ui.modal id="logout-others-modal" title="Выйти на других устройствах" :open="$sent === 'sessions' && $errors->any()">
        <form method="POST" action="{{ route('admin.profile.sessions.logout-others') }}">
            @csrf
            <input type="hidden" name="_form" value="sessions">
            <div class="modal-body">
                <x-admin.forms.input name="password" id="logout-password" label="Текущий пароль" type="password"
                    autocomplete="current-password" hint="Текущий сеанс останется активным."
                    :show-error="$sent === 'sessions'" required />
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-action="close-modal">Отмена</button>
                <button type="submit" class="btn btn-danger">Завершить сеансы</button>
            </div>
        </form>
    </x-admin.ui.modal>
@endpush
