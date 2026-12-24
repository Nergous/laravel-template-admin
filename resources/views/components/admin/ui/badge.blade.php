@props(['tone' => 'neutral', 'icon' => null])

{{-- tone: neutral | success | warning | danger | info | primary --}}
<span {{ $attributes->merge(['class' => "badge badge-{$tone}"]) }}>
    @if ($icon)
        <i data-feather="{{ $icon }}" aria-hidden="true"></i>
    @endif
    {{ $slot }}
</span>
