@php($me = auth()->user())

<aside class="sidebar" id="admin-sidebar" aria-label="Главное меню">
    <div class="sidebar-top">
        <div class="sidebar-header">
            <a href="{{ route('admin.dashboard') }}" class="sidebar-brand">
                <span class="sidebar-brand-logo" aria-hidden="true"><img src="{{ $favicon }}" alt=""></span>
                <span class="sidebar-brand-text">
                    <span class="sidebar-brand-name">{{ $appName }}</span>
                    <span class="sidebar-brand-sub">Панель управления</span>
                </span>
            </a>
            <button type="button" class="sidebar-close" aria-label="Закрыть меню" data-action="close-sidebar">
                <i data-feather="x"></i>
            </button>
        </div>

        <button type="button" class="sidebar-search" data-action="open-global-search">
            <i data-feather="search" aria-hidden="true"></i>
            <span>Поиск</span>
            <kbd>Ctrl K</kbd>
        </button>

        <nav class="menu">
            @foreach ($navSections as $section => $items)
                <div class="menu-group" role="group" aria-label="{{ $section }}">
                    <div class="menu-group-title" aria-hidden="true">{{ $section }}</div>
                    @foreach ($items as $item)
                        @php($active = request()->routeIs($item['active']))
                        <a href="{{ route($item['route']) }}" @class(['menu-item', 'active' => $active])
                            @if ($active) aria-current="page" @endif>
                            <i data-feather="{{ $item['icon'] }}" aria-hidden="true"></i>
                            <span class="menu-item-label">{{ $item['label'] }}</span>
                            @if ($item['badge'])
                                <span class="menu-badge">{{ $item['badge'] }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endforeach
        </nav>
    </div>

    <div class="sidebar-bottom">
        <div class="sidebar-tools">
            <button type="button" class="sidebar-tool" data-action="toggle-theme" aria-label="Переключить тему"
                title="Светлая / тёмная тема">
                <i data-feather="moon" aria-hidden="true"></i>
            </button>
            <button type="button" class="sidebar-tool" data-action="show-hotkeys" aria-label="Горячие клавиши"
                title="Горячие клавиши (?)">
                <i data-feather="command" aria-hidden="true"></i>
            </button>
        </div>

        <div class="sidebar-user">
            <x-admin.ui.avatar :name="$me->name" class="sidebar-user-avatar" />
            <span class="sidebar-user-info">
                <a href="{{ route('admin.profile.show') }}" class="sidebar-user-name" title="Мой профиль">{{ $me->name }}</a>
                <span class="sidebar-user-role">{{ $roleNames ?: 'Без роли' }}</span>
            </span>
            <form action="{{ route('logout') }}" method="POST" class="sidebar-logout">
                @csrf
                <button type="submit" class="sidebar-tool" aria-label="Выйти" title="Выйти">
                    <i data-feather="log-out" aria-hidden="true"></i>
                </button>
            </form>
        </div>
    </div>
</aside>
