@php
    $flashMessages = [];

    foreach (['success', 'error', 'warning', 'info'] as $type) {
        $message = session()->pull($type);

        if (is_string($message) && trim($message) !== '') {
            $flashMessages[$type] = $message;
        }
    }

    $flashMessages = array_unique($flashMessages);
    $toastVariants = [
        'success' => 'border-success/30 bg-surface text-success',
        'error' => 'border-danger/30 bg-surface text-danger',
        'warning' => 'border-warning/30 bg-surface text-warning',
        'info' => 'border-info/30 bg-surface text-info',
    ];
@endphp

@if ($flashMessages !== [])
    <div class="fixed inset-x-0 top-4 z-50 mx-auto flex w-full max-w-lg flex-col items-center gap-2 px-4 sm:inset-x-auto sm:right-4 sm:mx-0 sm:items-end sm:px-0" aria-live="polite" aria-atomic="false">
        @foreach ($flashMessages as $type => $message)
            <div
                x-data="{ visible: true }"
                x-show="visible"
                x-transition.opacity.duration.150ms
                role="{{ $type === 'error' ? 'alert' : 'status' }}"
                aria-live="{{ $type === 'error' ? 'assertive' : 'polite' }}"
                class="flex w-full items-start justify-between gap-4 rounded-md border px-4 py-3 text-body-small shadow-md {{ $toastVariants[$type] }}"
            >
                <p><span class="font-semibold">{{ ucfirst($type) }}:</span> {{ $message }}</p>
                <button
                    type="button"
                    x-on:click="visible = false"
                    class="shrink-0 rounded-sm px-2 py-1 text-caption font-semibold text-secondary-text hover:bg-background"
                    aria-label="Dismiss {{ $type }} message"
                >
                    Dismiss
                </button>
            </div>
        @endforeach
    </div>
@endif