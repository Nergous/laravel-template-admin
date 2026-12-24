<!DOCTYPE html>
<html lang="ru" data-accent="{{ $accent }}">

<head>
    @section('title', 'Вход')
    @include('admin.layouts.head')
    @vite(['resources/css/admin/admin.css', 'resources/js/admin/auth.js'])
</head>

<body>
    <main class="auth-page">
        <div class="auth-card">
            <div class="auth-brand">
                <span class="auth-logo" aria-hidden="true"><img src="{{ $favicon }}" alt=""></span>
                <div>
                    <div class="auth-brand-name">{{ $appName }}</div>
                    <div class="auth-brand-sub">Панель управления сайтом</div>
                </div>
            </div>

            <h1 class="auth-title">Вход</h1>

            @foreach (['error', 'warning'] as $type)
                @if (session($type))
                    <div class="auth-alert" role="alert">{{ session($type) }}</div>
                @endif
            @endforeach

            <form method="POST" action="{{ route('admin.login') }}" novalidate>
                @csrf

                <x-admin.forms.input name="email" label="Email" type="email" autocomplete="username" autofocus required />
                <x-admin.forms.input name="password" label="Пароль" type="password" autocomplete="current-password" required />

                <label class="auth-remember">
                    <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                    <span>Запомнить меня на этом устройстве</span>
                </label>

                <button type="submit" class="btn btn-primary btn-block auth-submit">Войти</button>
            </form>
        </div>
    </main>
</body>

</html>
