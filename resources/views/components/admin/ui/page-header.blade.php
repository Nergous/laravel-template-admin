@props(['title', 'subtitle' => null, 'breadcrumbs' => []])

{{-- Page title with optional breadcrumbs and actions (the slot). Flash messages belong to the layout. --}}
<div class="page-header">
    <div class="page-header-main">
        @if (count($breadcrumbs))
            <nav class="breadcrumbs" aria-label="Хлебные крошки">
                @foreach ($breadcrumbs as $label => $url)
                    <a href="{{ $url }}">{{ $label }}</a>
                    <span class="breadcrumbs-separator" aria-hidden="true">/</span>
                @endforeach
                <span class="active" aria-current="page">{{ $title }}</span>
            </nav>
        @endif
        <h1 class="page-title">{{ $title }}</h1>
        @if ($subtitle)
            <div class="page-subtitle">{{ $subtitle }}</div>
        @endif
    </div>

    <div class="page-actions">
        {{ $slot }}
    </div>
</div>
