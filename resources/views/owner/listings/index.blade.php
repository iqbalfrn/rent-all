@extends('layouts.owner.app')

@section('title', 'My listings — RENT-ALL')

@section('content')
    <div class="space-y-8">
        <header class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-heading-2 text-primary-text">My listings</h1>
                <p class="mt-1 text-body text-secondary-text">Manage the equipment you offer for rent.</p>
            </div>
            <a href="{{ route('owner.listings.create') }}" class="inline-flex min-h-10 items-center justify-center rounded-md border border-transparent bg-brand-700 px-4 py-2 text-body-small font-semibold text-white hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                New listing
            </a>
        </header>

        <x-ui.card padding="false">
            @if ($listings->isEmpty())
                <x-ui.empty-state
                    title="No listings yet"
                    description="Create your first listing to start offering equipment for rent."
                >
                    <x-slot:action>
                        <a href="{{ route('owner.listings.create') }}" class="inline-flex min-h-10 items-center justify-center rounded-md border border-transparent bg-brand-700 px-4 py-2 text-body-small font-semibold text-white hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                            New listing
                        </a>
                    </x-slot:action>
                </x-ui.empty-state>
            @else
                <ul class="divide-y divide-border">
                    @foreach ($listings as $listing)
                        @php $primaryImage = $listing->images->first(); @endphp
                        <li class="flex flex-wrap items-center gap-4 px-5 py-4">
                            <div class="h-16 w-16 shrink-0 overflow-hidden rounded-md border border-border bg-background">
                                @if ($primaryImage)
                                    <img
                                        src="{{ Storage::disk(config('filesystems.listing_images_disk'))->url($primaryImage->image_path) }}"
                                        alt="{{ $listing->equipment_name }}"
                                        class="h-full w-full object-cover"
                                        loading="lazy"
                                        width="64"
                                        height="64"
                                    >
                                @else
                                    <div class="flex h-full w-full items-center justify-center text-caption text-muted-text">No photo</div>
                                @endif
                            </div>

                            <div class="min-w-0 flex-1">
                                <p class="truncate text-body font-semibold text-primary-text">{{ $listing->equipment_name }}</p>
                                <p class="mt-0.5 text-caption text-muted-text">Added {{ $listing->created_at->diffForHumans() }}</p>
                                @if ($listing->rental_price !== null)
                                    <p class="mt-0.5 text-body-small font-semibold text-primary-text">
                                        Rp {{ number_format((float) $listing->rental_price, 0, ',', '.') }}/{{ $listing->rental_price_unit }}
                                    </p>
                                @endif
                            </div>

                            <div class="flex shrink-0 items-center gap-3">
                                <x-ui.badge :status="$listing->status" />
                                <a href="{{ route('owner.listings.show', $listing) }}" class="inline-flex min-h-10 items-center justify-center rounded-md border border-border bg-surface px-3 py-2 text-body-small font-semibold text-primary-text hover:bg-background focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                                    View
                                </a>
                                @can('update', $listing)
                                    <a href="{{ route('owner.listings.edit', $listing) }}" class="inline-flex min-h-10 items-center justify-center rounded-md border border-border bg-surface px-3 py-2 text-body-small font-semibold text-primary-text hover:bg-background focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                                        Edit
                                    </a>
                                @endcan
                            </div>
                        </li>
                    @endforeach
                </ul>

                @if ($listings->hasPages())
                    <div class="px-5 py-4">
                        <x-ui.pagination :paginator="$listings" />
                    </div>
                @endif
            @endif
        </x-ui.card>
    </div>
@endsection