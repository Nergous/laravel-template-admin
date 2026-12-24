{{-- Flash messages and the validation summary, printed once by the layout. --}}
@php
    $messages = array_filter([
        'success' => session('success'),
        'info' => session('info'),
        'warning' => session('warning'),
        'error' => session('error'),
    ]);

    if ($errors->any()) {
        $messages['error'] = $errors->count() > 1
            ? "Проверьте форму — ошибок: {$errors->count()}. {$errors->first()}"
            : $errors->first();
    }

    $icons = ['success' => 'check-circle', 'info' => 'info', 'warning' => 'alert-triangle', 'error' => 'alert-circle'];
@endphp

<div class="flash-stack" data-flash-stack>
    @foreach ($messages as $type => $text)
        <div class="flash-message {{ $type }}" @if ($type === 'error' || $type === 'warning') role="alert" data-sticky="true" @else role="status" @endif>
            <i data-feather="{{ $icons[$type] }}" class="flash-message-icon" aria-hidden="true"></i>
            <span class="flash-message-text">{{ $text }}</span>
            <button type="button" class="flash-message-close" data-flash-close aria-label="Закрыть">
                <i data-feather="x" aria-hidden="true"></i>
            </button>
        </div>
    @endforeach
</div>
