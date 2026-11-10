@props([
    'label' => 'Open menu',
    'align' => 'right',
])

<div
    x-data="dropdown"
    x-on:click.outside="close()"
    x-on:keydown="handleMenuKeydown($event)"
    class="relative inline-block text-left"
>
    <button
        x-ref="trigger"
        type="button"
        x-on:click="toggle()"
        x-on:keydown.arrow-down.stop.prevent="showAndFocusFirst()"
        x-on:keydown.arrow-up.stop.prevent="showAndFocusLast()"
        class="inline-flex items-center gap-2 rounded-md border border-border bg-surface px-3 py-2 text-body-small font-medium text-primary-text hover:bg-background"
        aria-haspopup="menu"
        x-bind:aria-expanded="open.toString()"
        aria-label="{{ $label }}"
    >
        @if (isset($trigger) && $trigger->isNotEmpty())
            {{ $trigger }}
        @else
            {{ $label }}
        @endif
    </button>

    <div
        x-ref="menu"
        x-show="open"
        x-transition.opacity.duration.100ms
        class="absolute z-40 mt-2 min-w-48 rounded-md border border-border bg-surface py-1 shadow-md {{ $align === 'left' ? 'left-0' : 'right-0' }}"
        role="menu"
        aria-label="{{ $label }}"
        style="display: none"
    >
        {{ $slot }}
    </div>
</div>