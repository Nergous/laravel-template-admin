{{-- Main column with an aside; on narrow screens the aside goes below. --}}
<div {{ $attributes->merge(['class' => 'form-layout']) }}>
    <div class="form-layout-main">
        {{ $slot }}
    </div>
    @isset($aside)
        <aside class="form-layout-aside" aria-label="Информация о записи">
            <div class="form-aside-sticky">
                {{ $aside }}
            </div>
        </aside>
    @endisset
</div>
