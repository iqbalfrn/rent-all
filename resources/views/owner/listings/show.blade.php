@extends('layouts.owner.app')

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
    @endphp

    <div class="space-y-8">
        <header class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-heading-2 text-primary-text">{{ $listing->equipment_name }}</h1>
                    <x-ui.badge :status="$listing->status" />
                </div>
                <p class="mt-1 text-body text-secondary-text">Added {{ $listing->created_at->diffForHumans() }}</p>
            </div>
            <a href="{{ route('owner.listings.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-md border border-border bg-surface px-4 py-2 text-body-small font-semibold text-primary-text hover:bg-background focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                Back to listings
            </a>
        </header>

        @if ($listing->status === 'suspended')
            <div class="rounded-md border border-danger/30 bg-danger/10 px-4 py-3 text-body-small text-danger" role="status">
                This listing has been suspended by an administrator and is read-only. It cannot be edited, republished, or deleted.
            </div>
        @elseif ($listing->status === 'archived')
            <div class="rounded-md border border-border bg-background px-4 py-3 text-body-small text-secondary-text" role="status">
                This listing is archived and read-only. Archived listings cannot be republished — create a new listing to offer this equipment again.
            </div>
        @endif

        @canany(['update', 'updateAvailability', 'archive', 'delete'], $listing)
            <div class="flex flex-wrap items-center gap-3">
                @can('update', $listing)
                    <a href="{{ route('owner.listings.edit', $listing) }}" class="inline-flex min-h-10 items-center justify-center rounded-md border border-transparent bg-brand-700 px-4 py-2 text-body-small font-semibold text-white hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                        Edit listing
                    </a>
                @endcan

                @can('updateAvailability', $listing)
                    <form method="POST" action="{{ route('owner.listings.availability', $listing) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="{{ $listing->status === 'published' ? 'unavailable' : 'published' }}">
                        <x-ui.button type="submit" variant="secondary">
                            {{ $listing->status === 'published' ? 'Mark unavailable' : 'Publish listing' }}
                        </x-ui.button>
                    </form>
                @endcan

                @can('archive', $listing)
                    <x-ui.modal title="Archive listing" size="sm" destructive>
                        <x-slot:trigger>
                            <span class="inline-flex min-h-10 items-center justify-center rounded-md border border-border bg-surface px-4 py-2 text-body-small font-semibold text-primary-text hover:bg-background">
                                Archive
                            </span>
                        </x-slot:trigger>
                        <p>Archiving is permanent. This listing will become read-only and cannot be republished. To offer this equipment again later, you will need to create a new listing.</p>
                        <x-slot:footer>
                            <form method="POST" action="{{ route('owner.listings.archive', $listing) }}">
                                @csrf
                                @method('PATCH')
                                <x-ui.button type="submit" variant="danger">Archive listing</x-ui.button>
                            </form>
                        </x-slot:footer>
                    </x-ui.modal>
                @endcan

                @can('delete', $listing)
                    <x-ui.modal title="Delete listing" size="sm" destructive>
                        <x-slot:trigger>
                            <span class="inline-flex min-h-10 items-center justify-center rounded-md border border-transparent bg-danger px-4 py-2 text-body-small font-semibold text-white hover:bg-danger/90">
                                Delete
                            </span>
                        </x-slot:trigger>
                        <p>This permanently deletes the listing and its photos. Existing rental records are kept and will retain the equipment name. This action cannot be undone.</p>
                        <x-slot:footer>
                            <form method="POST" action="{{ route('owner.listings.destroy', $listing) }}">
                                @csrf
                                @method('DELETE')
                                <x-ui.button type="submit" variant="danger">Delete listing</x-ui.button>
                            </form>
                        </x-slot:footer>
                    </x-ui.modal>
                @endcan
            </div>
        @endcanany

        @if ($listing->images->isNotEmpty())
            <section aria-labelledby="gallery-title">
                <h2 id="gallery-title" class="text-heading-3 text-primary-text">Photos</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($listing->images as $image)
                        <img
                            src="{{ Storage::disk(config('filesystems.listing_images_disk'))->url($image->image_path) }}"
                            alt="Photo {{ $image->sort_order }} of {{ $listing->equipment_name }}"
                            class="aspect-square w-full rounded-lg border border-border object-cover"
                            loading="lazy"
                            width="400"
                            height="400"
                        >
                    @endforeach
                </div>
            </section>
        @endif

        <x-ui.card>
            <x-slot:header>
                <h2 class="text-heading-3 text-primary-text">Details</h2>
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
                    <dt class="text-caption font-semibold uppercase text-muted-text">Status</dt>
                    <dd class="mt-1"><x-ui.badge :status="$listing->status" /></dd>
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

                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Rental price</dt>
                    <dd class="mt-1 text-body text-primary-text">
                        @if ($listing->rental_price !== null)
                            Rp {{ number_format((float) $listing->rental_price, 0, ',', '.') }}/{{ $listing->rental_price_unit }}
                        @else
                            <span class="text-muted-text">Not listed</span>
                        @endif
                    </dd>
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
@endsection