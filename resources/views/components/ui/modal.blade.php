@props([
    'id' => (string) \Illuminate\Support\Str::uuid(),
    'title',
    'size' => 'md',
    'destructive' => false,
])

@php
    $sizes = [
        'sm' => 'max-w-md',
        'md' => 'max-w-2xl',
        'lg' => 'max-w-4xl',
    ];
@endphp

<div x-data="modal" x-on:keydown.escape.window="close()">
    @if (isset($trigger) && $trigger->isNotEmpty())
        <button
            x-ref="trigger"
            type="button"
            class="inline-flex items-center justify-center rounded-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700"
            x-on:click="show()"
            aria-haspopup="dialog"
            aria-controls="{{ $id }}"
        >
            {{ $trigger }}
        </button>
    @endif

    <div
        x-show="open"
        x-transition.opacity.duration.150ms
        x-on:click.self="close()"
        class="fixed inset-0 z-50 flex items-center justify-center bg-primary-text/50 p-4"
        style="display: none"
    >
        <section
            x-ref="dialog"
            x-on:keydown.tab="trapFocus($event)"
            id="{{ $id }}"
            role="{{ $destructive ? 'alertdialog' : 'dialog' }}"
            aria-modal="true"
            aria-labelledby="{{ $id }}-title"
            aria-describedby="{{ $id }}-description"
            class="w-full {{ $sizes[$size] ?? $sizes['md'] }} max-h-[calc(100dvh-2rem)] overflow-y-auto rounded-lg border border-border bg-surface shadow-lg"
        >
            <header class="flex items-start justify-between gap-4 border-b border-border px-5 py-4">
                <h2 id="{{ $id }}-title" class="text-heading-3 text-primary-text">
                    {{ $title }}
                </h2>
                <button
                    type="button"
                    x-on:click="close()"
                    class="rounded-sm px-2 py-1 text-body-small text-secondary-text hover:bg-background"
                    aria-label="Close dialog"
                >
                    Close
                </button>
            </header>

            <div id="{{ $id }}-description" class="px-5 py-5 text-body text-secondary-text">
                {{ $slot }}
            </div>

            @if (isset($footer) && $footer->isNotEmpty())
                <footer class="flex flex-wrap justify-end gap-2 border-t border-border bg-background px-5 py-4">
                    {{ $footer }}
                </footer>
            @endif
        </section>
    </div>
</div>