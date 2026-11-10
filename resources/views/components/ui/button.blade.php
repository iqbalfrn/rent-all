@props([
    'variant' => 'primary',
    'type' => 'button',
    'loading' => false,
    'disabled' => false,
])

@php
    $variants = [
        'primary' => 'border-transparent bg-brand-700 text-white hover:bg-brand-800 focus-visible:outline-brand-700',
        'secondary' => 'border-border bg-surface text-primary-text hover:bg-background',
        'danger' => 'border-transparent bg-danger text-white hover:bg-danger/90',
    ];
@endphp

<button
    {{ $attributes->class([
        'inline-flex min-h-10 items-center justify-center gap-2 rounded-md border px-4 py-2 text-body-small font-semibold transition-colors duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 disabled:cursor-not-allowed disabled:border-border disabled:bg-disabled disabled:text-disabled-text disabled:opacity-100',
        $variants[$variant] ?? $variants['primary'],
    ]) }}
    type="{{ $type }}"
    @disabled($disabled || $loading)
    aria-busy="{{ $loading ? 'true' : 'false' }}"
>
    @if ($loading)
        <x-ui.loading size="sm" label="Loading" />
    @elseif (isset($icon))
        <span class="inline-flex shrink-0" aria-hidden="true">{{ $icon }}</span>
    @endif

    <span>{{ $slot }}</span>
</button>