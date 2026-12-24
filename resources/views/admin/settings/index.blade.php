@extends('admin.layouts.app')

@section('title', 'Настройки')

@php
    $value = fn (string $group, string $key) => $settings[$group][$key] ?? null;
    $tabs = ['general' => 'Общие', 'seo' => 'SEO', 'security' => 'Безопасность', 'appearance' => 'Оформление'];

    // A tab with a validation error opens first, otherwise the one in ?tab=.
    $active = collect($tabs)->keys()->first(fn (string $key) => collect($errors->keys())
        ->contains(fn (string $field) => str_starts_with($field, "settings.{$key}.")))
        ?? (array_key_exists(request('tab'), $tabs) ? request('tab') : 'general');

    $timezones = [];
    $now = new \DateTimeImmutable;
    foreach (\DateTimeZone::listIdentifiers() as $zone) {
        $offset = $now->setTimezone(new \DateTimeZone($zone))->format('P');
        $timezones[$zone] = $zone === 'UTC' ? 'UTC' : "{$zone} (UTC{$offset})";
    }
    $zone = $value('general', 'timezone');
    if ($zone && ! isset($timezones[$zone])) {
        $timezones[$zone] = $zone;
    }
@endphp

@section('content')
    <x-admin.ui.page-header title="Настройки" subtitle="Конфигурация и SEO" />

    <form method="POST" action="{{ route('admin.settings.update') }}" data-main-form data-settings
        @if ($errors->any()) data-unsaved @endif novalidate>
        @csrf
        @method('PUT')

        <div class="tabs" role="tablist" aria-label="Разделы настроек">
            @foreach ($tabs as $key => $label)
                <button type="button" class="tab" role="tab" id="tab-{{ $key }}" data-tab="{{ $key }}"
                    aria-controls="panel-{{ $key }}" aria-selected="{{ $key === $active ? 'true' : 'false' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        <section class="card form-card" role="tabpanel" id="panel-general" aria-labelledby="tab-general"
            @if ($active !== 'general') hidden @endif>
            <x-admin.forms.input name="settings[general][app_name]" label="Название приложения"
                :value="$value('general', 'app_name')" placeholder="app-name" />
            <x-admin.forms.select name="settings[general][timezone]" label="Часовой пояс" :options="$timezones"
                :selected="$zone" hint="Даты в админке показываются в этом поясе" />
            <x-admin.forms.media name="settings[general][favicon]" label="Favicon"
                :value="$value('general', 'favicon')" hint="Иконка вкладки браузера" />
        </section>

        <section class="card form-card" role="tabpanel" id="panel-seo" aria-labelledby="tab-seo"
            @if ($active !== 'seo') hidden @endif>
            <x-admin.forms.input name="settings[seo][meta_title_template]" label="Шаблон meta-заголовка"
                :value="$value('seo', 'meta_title_template')" placeholder="%s — app-name"
                hint="%s заменяется названием страницы" />
            <x-admin.forms.textarea name="settings[seo][meta_description]" label="Meta-описание" rows="3"
                :value="$value('seo', 'meta_description')" placeholder="Краткое описание сайта для поисковой выдачи" />
            <x-admin.forms.input name="settings[seo][canonical_domain]" label="Канонический домен"
                :value="$value('seo', 'canonical_domain')" placeholder="https://example.com" />
            <x-admin.forms.media name="settings[seo][og_image]" label="OG-изображение"
                :value="$value('seo', 'og_image')" hint="Превью ссылки в соцсетях" />
            <x-admin.forms.toggle name="settings[seo][indexable]" label="Индексация поисковиками"
                :checked="(bool) $value('seo', 'indexable')" hint="robots: index / noindex" />
            <x-admin.forms.toggle name="settings[seo][sitemap]" label="Карта сайта (sitemap.xml)"
                :checked="(bool) $value('seo', 'sitemap')"
                hint="Флаг для публичной части: генерацию подключает разработчик сайта" />
        </section>

        <section class="card form-card" role="tabpanel" id="panel-security" aria-labelledby="tab-security"
            @if ($active !== 'security') hidden @endif>
            <div class="form-row">
                <x-admin.forms.input name="settings[security][session_lifetime]" type="number" min="1" max="43200"
                    label="Время жизни сессии, мин" :value="$value('security', 'session_lifetime')"
                    placeholder="120" />
                <x-admin.forms.input name="settings[security][login_throttle]" type="number" min="1" max="1000"
                    label="Лимит попыток входа" :value="$value('security', 'login_throttle')" placeholder="5"
                    hint="В минуту с одного адреса и email" />
            </div>
        </section>

        <section class="card form-card" role="tabpanel" id="panel-appearance" aria-labelledby="tab-appearance"
            @if ($active !== 'appearance') hidden @endif>
            <x-admin.forms.field name="settings.appearance.accent" for="settings-appearance-accent"
                label="Акцентный цвет"
                hint="Кнопки, ссылки, выделение и активные пункты меню — для всех пользователей">
                <div class="accent-picker" role="radiogroup" aria-label="Акцентный цвет">
                    @foreach ($accents as $option)
                        <label class="accent-option" data-accent="{{ $option['value'] }}">
                            <input type="radio" name="settings[appearance][accent]" value="{{ $option['value'] }}"
                                @checked(old('settings.appearance.accent', $value('appearance', 'accent') ?? $accent) === $option['value'])>
                            <span class="accent-swatch" aria-hidden="true"></span>
                            <span>{{ $option['label'] }}</span>
                        </label>
                    @endforeach
                </div>
            </x-admin.forms.field>
        </section>

        @can('settings.edit')
            <x-admin.forms.form-actions>
                <button type="reset" class="btn btn-ghost">Отменить изменения</button>
            </x-admin.forms.form-actions>
        @endcan
    </form>
@endsection
