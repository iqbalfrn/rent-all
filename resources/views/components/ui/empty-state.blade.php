@props([
    'title',
    'description' => null,
])

<section {{ $attributes->class(['flex flex-col items-center px-6 py-12 text-center']) }}>
    @if (isset($icon) && $icon->isNotEmpty())
        <div class="mb-4 text-muted-text" aria-hidden="true">{{ $icon }}</div>
    @endif

    <h2 class="text-heading-3 text-primary-text">{{ $title }}</h2>

    @if ($description)
        <p class="mt-2 max-w-prose text-body text-secondary-text">{{ $description }}</p>
    @endif

    @if (isset($action) && $action->isNotEmpty())
        <div class="mt-5">{{ $action }}</div>
    @endif
</section>