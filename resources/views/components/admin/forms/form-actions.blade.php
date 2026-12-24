@props(['submitLabel' => 'Сохранить', 'form' => null, 'cancelUrl' => null])

{{-- Floating save bar with the "unsaved changes" indicator. Extra buttons go into the slot. --}}
<div class="floating-action-bar form-actions-bar" role="region" aria-label="Сохранение">
    <span class="form-dirty-indicator" data-dirty-indicator hidden>
        <span class="form-dirty-dot" aria-hidden="true"></span>
        Есть несохранённые изменения
    </span>
    <span class="form-saved-indicator" data-clean-indicator>
        <i data-feather="check" aria-hidden="true"></i> Изменений нет
    </span>

    <div class="form-actions-bar__actions">
        {{ $slot }}

        @if ($cancelUrl)
            <a href="{{ $cancelUrl }}" class="btn btn-ghost">Отмена</a>
        @endif

        <button type="submit" class="btn btn-primary" @if ($form) form="{{ $form }}" @endif title="Ctrl+S">
            {{ $submitLabel }}
        </button>
    </div>
</div>
