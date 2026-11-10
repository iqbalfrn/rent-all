@props([
    'variant' => 'neutral',
    'status' => null,
])

@php
    $statusVariants = [
        'published' => 'success',
        'unavailable' => 'warning',
        'archived' => 'neutral',
        'suspended' => 'danger',
        'planned' => 'info',
        'ongoing' => 'info',
        'completed' => 'success',
        'cancelled' => 'neutral',
        'active' => 'success',
        'inactive' => 'neutral',
    ];
    $variants = [
        'success' => 'bg-success/10 text-success',
        'warning' => 'bg-warning/10 text-warning',
        'danger' => 'bg-danger/10 text-danger',
        'info' => 'bg-info/10 text-info',
        'neutral' => 'bg-disabled text-secondary-text',
    ];
    $normalizedStatus = $status === null ? null : strtolower($status);
    $selectedVariant = $normalizedStatus === null ? $variant : ($statusVariants[$normalizedStatus] ?? 'neutral');
    $label = $slot->isNotEmpty() ? $slot : ($status === null ? '' : ucfirst($normalizedStatus));
@endphp

<span {{ $attributes->class([
    'inline-flex items-center rounded-full px-2.5 py-1 text-caption font-semibold',
    $variants[$selectedVariant] ?? $variants['neutral'],
]) }}>
    {{ $label }}
</span>