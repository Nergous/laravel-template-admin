@props(['title', 'icon' => 'inbox'])

<div {{ $attributes->merge(['class' => 'empty-state']) }}>
    <div class="empty-state-icon">
        <i data-feather="{{ $icon }}" aria-hidden="true"></i>
    </div>
    <div class="empty-state-title">{{ $title }}</div>
    {{ $slot }}
</div>
