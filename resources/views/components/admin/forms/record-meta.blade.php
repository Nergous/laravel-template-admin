@props(['model'])

{{-- ID, dates and authors of a record. --}}
<section class="card">
    <h2 class="card-title">Сведения</h2>
    <dl class="details">
        <div><dt>ID</dt><dd>#{{ $model->id }}</dd></div>
        {{ $slot }}
        <div><dt>Добавлен</dt><dd><x-admin.ui.date :value="$model->created_at" format="d.m.Y H:i" /></dd></div>
        <div><dt>Обновлён</dt><dd><x-admin.ui.date :value="$model->updated_at" format="d.m.Y H:i" /></dd></div>
        <div><dt>Создал</dt><dd>{{ $model->creator?->name ?? '—' }}</dd></div>
        <div><dt>Изменил</dt><dd>{{ $model->editor?->name ?? '—' }}</dd></div>
    </dl>
</section>
