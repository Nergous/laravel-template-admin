@extends('admin.layouts.app')

@section('title', 'Главная')

@inject('time', 'App\Services\System\DisplayTime')

@php
    $hour = $time->now()->hour;
    $greeting = $hour < 6 ? 'Доброй ночи' : ($hour < 12 ? 'Доброе утро' : ($hour < 18 ? 'Добрый день' : 'Добрый вечер'));
    $firstName = \Illuminate\Support\Str::of(auth()->user()->name)->explode(' ')->first();

    $cards = [
        'media' => ['label' => 'Медиафайлы', 'icon' => 'image', 'url' => fn () => route('admin.media.index', ($stats['media']['no_alt'] ?? 0) > 0 ? ['usage' => 'no_alt'] : [])],
        'users' => ['label' => 'Пользователи', 'icon' => 'users', 'url' => fn () => route('admin.users.index')],
        'logins' => ['label' => 'Входы за 24 ч', 'icon' => 'activity', 'url' => fn () => route('admin.activity-log.index')],
    ];
@endphp

@section('content')
    <x-admin.ui.page-header :title="$greeting.', '.$firstName" subtitle="Обзор рабочего пространства">
        @can('media.upload')
            <a href="{{ route('admin.media.index') }}" class="btn btn-secondary">
                <i data-feather="upload" aria-hidden="true"></i> Загрузить файлы
            </a>
        @endcan
        @can('users.create')
            <a href="{{ route('admin.users.create') }}" class="btn btn-primary">
                <i data-feather="plus" aria-hidden="true"></i> Создать пользователя
            </a>
        @endcan
    </x-admin.ui.page-header>

    <div class="stat-grid">
        @foreach ($cards as $key => $card)
            @if (isset($stats[$key]))
                <div class="stat-card">
                    <a href="{{ $card['url']() }}" class="stat-card-main">
                        <span class="stat-card-icon"><i data-feather="{{ $card['icon'] }}" aria-hidden="true"></i></span>
                        <span class="stat-card-label">{{ $card['label'] }}</span>
                        <span class="stat-card-value">{{ number_format($stats[$key]['value'], 0, ',', ' ') }}</span>
                        <span class="stat-card-caption">
                            @isset($stats[$key]['bytes'])
                                {{ \App\Support\FileSize::format($stats[$key]['bytes']) }} ·
                            @endisset
                            {{ $stats[$key]['sub'] }}
                        </span>
                    </a>
                    @isset($stats[$key]['spark'])
                        @php($max = max(1, ...$stats[$key]['spark']))
                        <div class="sparkline" role="img" aria-label="Входы за 7 дней: {{ implode(', ', $stats[$key]['spark']) }}">
                            @foreach ($stats[$key]['spark'] as $value)
                                <span style="height: {{ max(6, (int) round($value / $max * 100)) }}%"></span>
                            @endforeach
                        </div>
                    @endisset
                </div>
            @endif
        @endforeach
    </div>

    @if ($attention !== [])
        <section class="dashboard-panel">
            <div class="dashboard-panel-header">
                <h2 class="dashboard-panel-title">Требует внимания</h2>
            </div>
            <ul class="attention-list">
                @foreach ($attention as $item)
                    <li>
                        <a href="{{ $item['url'] }}" class="attention-item attention-item-{{ $item['tone'] }}">
                            <i data-feather="alert-triangle" aria-hidden="true"></i>
                            <span class="attention-label">{{ $item['label'] }}</span>
                            <span class="attention-value">{{ $item['value'] }}</span>
                            <i data-feather="chevron-right" aria-hidden="true"></i>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @can('activity-log.view')
        <section class="dashboard-panel">
            <div class="dashboard-panel-header">
                <h2 class="dashboard-panel-title">Последние действия</h2>
                <a href="{{ route('admin.activity-log.index') }}" class="dashboard-panel-link">Весь журнал →</a>
            </div>
            @if ($recentActivity)
                <ul class="dashboard-activity-list">
                    @foreach ($recentActivity as $entry)
                        <x-admin.activity.item :entry="$entry" />
                    @endforeach
                </ul>
            @else
                <p class="dashboard-panel-empty">Действия пользователей появятся здесь.</p>
            @endif
        </section>
    @endcan
@endsection
