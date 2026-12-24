<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title') — {{ $appName }}</title>
<link rel="icon" href="{{ $favicon }}">

{{-- The saved theme applies before the styles load (CSP nonce). --}}
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    try {
        if (localStorage.getItem('admin-theme') === 'dark') {
            document.documentElement.setAttribute('data-theme', 'dark');
        }
    } catch (e) {}
</script>
