@props([
    'size' => 'md',
    'label' => 'Loading',
])

@php
    $sizes = [
        'sm' => 'size-4 border-2',
        'md' => 'size-6 border-2',
        'lg' => 'size-8 border-[3px]',
    ];
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-2']) }} role="status" aria-live="polite" aria-label="{{ $label }}">
    <span class="{{ $sizes[$size] ?? $sizes['md'] }} animate-spin rounded-full border-brand-600 border-t-transparent motion-reduce:animate-none" aria-hidden="true"></span>
    <span class="sr-only">{{ $label }}</span>
</span>