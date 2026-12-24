@props(['value' => null, 'format' => 'd.m.Y', 'empty' => '—'])

{{-- A stored (UTC) moment shown in the time zone from the settings. --}}
@inject('time', 'App\Services\System\DisplayTime')

@if ($value)
    <time datetime="{{ $value->toIso8601String() }}" {{ $attributes }}>{{ $time->format($value, $format) }}</time>
@else
    <span {{ $attributes->merge(['class' => 'text-muted']) }}>{{ $empty }}</span>
@endif
