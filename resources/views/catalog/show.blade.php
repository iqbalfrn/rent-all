@extends('layouts.public')

@section('title', $listing->equipment_name.' — RENT-ALL')

@section('content')
    @php
        $conditionLabels = [
            'good' => 'Good',
            'minor_defect' => 'Minor defect',
            'major_defect' => 'Major defect',
        ];
        $categoryPath = $listing->category?->parent
            ? $listing->category->parent->name.' — '.$listing->category->name
            : $listing->category?->name;
        $regionPath = $listing->region?->parent
            ? $listing->region->parent->name.' — '.$listing->region->name
            : $listing->region?->name;
        $gallery = $listing->images->map(fn ($image): array => [
            'src' => Storage::disk(config('filesystems.listing_images_disk'))->url($image->image_path),
            'alt' => 'Photo '.$image->sort_order.' of '.$listing->equipment_name,
        ])->values();
        $ownerDisplayName = $listing->owner->full_name ?: $listing->owner->username;
        $waLink = $listing->owner->whatsapp_number !== null
            ? app(App\Services\WhatsAppNormalizer::class)->link($listing->owner->whatsapp_number, $listing->equipment_name)
            : null;
    @endphp

    <div class="space-y-8">
        <header>
            <a href="{{ route('catalog.index') }}" class="inline-flex items-center gap-1 rounded-sm text-body-small font-semibold text-brand-800 hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                Back to catalog
            </a>
            <h1 class="mt-2 text-heading-2 text-primary-text">{{ $listing->equipment_name }}</h1>
            <p class="mt-1 text-body text-secondary-text">
                {{ $categoryPath }} · {{ $regionPath }} · {{ $listing->area_detail }}
            </p>
        </header>

        <div class="grid gap-8 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
            <div class="space-y-8">
                @if ($gallery->isNotEmpty())
                    <section aria-labelledby="gallery-title" x-data="{ active: 0, images: {{ Js::from($gallery) }} }">
                        <h2 id="gallery-title" class="sr-only">Photos</h2>
                        <figure class="aspect-[4/3] overflow-hidden rounded-xl border border-border bg-background">
                            <img
                                src="{{ $gallery[0]['src'] }}"
                                alt="{{ $gallery[0]['alt'] }}"
                                x-bind:src="images[active].src"
                                x-bind:alt="images[active].alt"
                                class="size-full object-cover"
                                width="960"
                                height="720"
                                decoding="async"
                            >
                        </figure>
                        @if ($gallery->count() > 1)
                            <div class="mt-3 flex flex-wrap gap-3">
                                <template x-for="(image, index) in images" x-bind:key="index">
                                    <button
                                        type="button"
                                        x-on:click="active = index"
                                        x-bind:aria-current="active === index ? 'true' : null"
                                        x-bind:class="active === index ? 'border-brand-700' : 'border-border'"
                                        class="overflow-hidden rounded-md border-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700"
                                    >
                                        <img x-bind:src="image.src" x-bind:alt="'Show photo ' + (index + 1)" class="h-16 w-16 object-cover" loading="lazy" width="64" height="64">
                                    </button>
                                </template>
                            </div>
                        @endif
                    </section>
                @endif

                <x-ui.card>
                    <x-slot:header>
                        <h2 class="text-heading-3 text-primary-text">Equipment details</h2>
                    </x-slot:header>

                    <dl class="grid gap-x-8 gap-y-5 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <dt class="text-caption font-semibold uppercase text-muted-text">Description</dt>
                            <dd class="mt-1 whitespace-pre-line text-body text-primary-text">{{ $listing->description }}</dd>
                        </div>

                        <div>
                            <dt class="text-caption font-semibold uppercase text-muted-text">Condition</dt>
                            <dd class="mt-1 text-body text-primary-text">{{ $conditionLabels[$listing->condition] ?? $listing->condition }}</dd>
                        </div>

                        <div>
                            <dt class="text-caption font-semibold uppercase text-muted-text">Category</dt>
                            <dd class="mt-1 text-body text-primary-text">{{ $categoryPath ?? '—' }}</dd>
                        </div>

                        <div>
                            <dt class="text-caption font-semibold uppercase text-muted-text">Region</dt>
                            <dd class="mt-1 text-body text-primary-text">{{ $regionPath ?? '—' }}</dd>
                        </div>

                        <div>
                            <dt class="text-caption font-semibold uppercase text-muted-text">Area detail</dt>
                            <dd class="mt-1 text-body text-primary-text">{{ $listing->area_detail }}</dd>
                        </div>

                        @if ($listing->rental_terms)
                            <div class="sm:col-span-2">
                                <dt class="text-caption font-semibold uppercase text-muted-text">Rental terms</dt>
                                <dd class="mt-1 whitespace-pre-line text-body text-primary-text">{{ $listing->rental_terms }}</dd>
                            </div>
                        @endif
                    </dl>
                </x-ui.card>
            </div>

            <div class="space-y-6">
                <x-ui.card>
                    <x-slot:header>
                        <h2 class="text-heading-3 text-primary-text">Advertised rental price</h2>
                    </x-slot:header>

                    @if ($listing->rental_price !== null)
                        <p class="text-heading-2 text-primary-text">
                            Rp {{ number_format((float) $listing->rental_price, 0, ',', '.') }}<span class="text-body text-secondary-text">/{{ $listing->rental_price_unit }}</span>
                        </p>
                    @else
                        <p class="text-body text-muted-text">Price not listed</p>
                    @endif
                    <p class="mt-2 text-body-small text-secondary-text">
                        This is the owner's advertised offer, not a booking or transaction amount.
                    </p>
                </x-ui.card>

                <x-ui.card>
                    <x-slot:header>
                        <h2 class="text-heading-3 text-primary-text">Offered by</h2>
                    </x-slot:header>

                    <p class="text-body font-semibold text-primary-text">{{ $ownerDisplayName }}</p>
                    <p class="mt-1 text-body-small text-secondary-text">Member since {{ $listing->owner->created_at->format('F Y') }}</p>

                    @if ($listing->owner->address)
                        <div class="mt-4">
                            <p class="text-caption font-semibold uppercase text-muted-text">Address</p>
                            <p class="mt-1 whitespace-pre-line text-body-small text-secondary-text">{{ $listing->owner->address }}</p>
                        </div>
                    @endif

                    @if ($waLink !== null)
                        <a
                            href="{{ $waLink }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="mt-4 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-md border border-transparent bg-brand-700 px-4 py-2 text-body-small font-semibold text-white transition-colors duration-150 hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/></svg>
                            Hubungi via WhatsApp
                        </a>
                    @else
                        <p class="mt-3 text-body-small text-muted-text">This owner has not provided a WhatsApp contact yet.</p>
                    @endif
                </x-ui.card>
            </div>
        </div>
    </div>
@endsection