@props(['name'])

@php
    $initials = collect(preg_split('/\s+/u', trim((string) $name)))
        ->filter()
        ->take(2)
        ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

<span {{ $attributes->merge(['class' => 'avatar']) }} aria-hidden="true">{{ $initials ?: '?' }}</span>
