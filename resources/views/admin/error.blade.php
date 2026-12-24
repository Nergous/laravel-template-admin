@php
    $pages = [
        403 => ['Доступ запрещён', 'У вашей учётной записи нет прав на этот раздел или действие.'],
        404 => ['Страница не найдена', 'Запись удалена или адрес введён с ошибкой.'],
        429 => ['Слишком много запросов', 'Подождите минуту и попробуйте снова.'],
        500 => ['Ошибка сервера', 'Что-то пошло не так. Мы уже записали ошибку в журнал.'],
        503 => ['Идут технические работы', 'Панель скоро снова заработает.'],
    ];
    [$heading, $text] = $pages[$status] ?? $pages[500];
@endphp
<!DOCTYPE html>
<html lang="ru" data-accent="{{ $accent }}">

<head>
    @section('title', $heading)
    @include('admin.layouts.head')
    @vite(['resources/css/admin/admin.css'])
</head>

<body>
    <main class="auth-page">
        <div class="auth-card error-card">
            <div class="error-card-code">{{ $status }}</div>
            <h1 class="auth-title">{{ $heading }}</h1>
            <p class="text-muted">{{ $text }}</p>
            <a href="{{ url('/admin') }}" class="btn btn-primary btn-block">На главную</a>
        </div>
    </main>
</body>

</html>
