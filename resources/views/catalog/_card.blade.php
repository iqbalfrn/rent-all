@props(['listing'])

@php
    $primaryImage = $listing->images->first();
    $owner = $listing->owner;
    $ownerDisplayName = $owner?->full_name ?: $owner?->username;
    $waLink = $owner?->whatsapp_number !== null
        ? app(App\Services\WhatsAppNormalizer::class)->link($owner->whatsapp_number, $listing->equipment_name)
        : null;
@endphp

<x-ui.card padding="false" {{ $attributes->class(['min-w-0']) }}>
    <a href="{{ route('catalog.show', $listing) }}" class="block focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
        <figure class="relative aspect-[4/3] overflow-hidden bg-background">
            @if ($primaryImage)
                <img
                    src="{{ Storage::disk(config('filesystems.listing_images_disk'))->url($primaryImage->image_path) }}"
                    alt="{{ $listing->equipment_name }}"
                    class="size-full object-cover"
                    loading="lazy"
                    decoding="async"
                    width="720"
                    height="540"
                >
            @else
                <div class="flex size-full items-center justify-center text-body-small text-muted-text">No photo</div>
            @endif
        </figure>
        <div class="p-4 pb-3">
            <p class="truncate text-caption font-semibold uppercase text-brand-800">{{ $listing->category?->name }}</p>
            <h3 class="mt-1 truncate text-body font-semibold text-primary-text">{{ $listing->equipment_name }}</h3>
            <p class="mt-1 truncate text-body-small text-secondary-text">{{ $listing->region?->name }} · {{ $listing->area_detail }}</p>
            <p class="mt-2 text-body-small font-semibold text-primary-text">
                @if ($listing->rental_price !== null)
                    Rp {{ number_format((float) $listing->rental_price, 0, ',', '.') }}/{{ $listing->rental_price_unit }}
                @else
                    <span class="font-normal text-muted-text">Price not listed</span>
                @endif
            </p>
        </div>
    </a>
    <div class="border-t border-border px-4 py-3">
        <p class="truncate text-body-small font-semibold text-primary-text">{{ $ownerDisplayName }}</p>
        @if ($owner?->address)
            <p class="mt-0.5 line-clamp-1 text-caption text-muted-text" title="{{ $owner->address }}">{{ $owner->address }}</p>
        @endif
        @if ($waLink !== null)
            <a
                href="{{ $waLink }}"
                target="_blank"
                rel="noopener noreferrer"
                class="mt-2 inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-md border border-transparent bg-brand-700 px-4 py-2 text-body-small font-semibold text-white transition-colors duration-150 hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700"
                aria-label="Contact {{ $ownerDisplayName }} via WhatsApp about {{ $listing->equipment_name }}"
            >
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/></svg>
                WhatsApp
            </a>
        @else
            <p class="mt-2 text-caption text-muted-text">WhatsApp contact not available yet.</p>
        @endif
    </div>
</x-ui.card>