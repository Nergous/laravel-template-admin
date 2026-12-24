<!DOCTYPE html>
{{-- data-accent: the accent color preset from the settings (tokens/_accents.css). --}}
<html lang="ru" data-accent="{{ $accent }}">

<head>
    @include('admin.layouts.head')
    @if ($sessionLifetime)
        <meta name="session-lifetime" content="{{ $sessionLifetime }}">
    @endif
    <meta name="session-ping-url" content="{{ route('admin.session.ping') }}">
    <meta name="search-url" content="{{ route('admin.search') }}">
    <meta name="search-commands" content="{{ json_encode($searchCommands, JSON_UNESCAPED_UNICODE) }}">
    {{-- Endpoints of the media picker and the uploader (lib/upload.js, widgets/picker.js). --}}
    @can('media.view')
        <meta name="media-browse-url" content="{{ route('admin.media.browse') }}">
    @endcan
    @can('media.upload')
        <meta name="media-upload-url" content="{{ route('admin.media.store') }}">
    @endcan
    {{-- Replacing a file (media.edit) is polled like an upload. --}}
    @canany(['media.upload', 'media.edit'])
        <meta name="media-poll-url" content="{{ route('admin.media.poll') }}">
    @endcanany
    @vite(['resources/css/admin/admin.css', 'resources/js/admin/admin.js'])
</head>

<body>
    <x-admin.ui.skip-link />

    <button type="button" class="mobile-menu-toggle" aria-label="Открыть меню" aria-controls="admin-sidebar"
        aria-expanded="false" data-action="toggle-sidebar">
        <i data-feather="menu"></i>
    </button>

    <div class="sidebar-overlay" data-action="close-sidebar" hidden></div>

    <x-admin.ui.flash />

    <div class="layout">
        @include('admin.layouts.sidebar')

        <main id="admin-main" tabindex="-1" class="content">
            @yield('content')
        </main>
    </div>

    @stack('modals')
</body>

</html>
