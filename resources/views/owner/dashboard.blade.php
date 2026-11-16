@extends('layouts.owner.app')

@section('title', 'Dashboard — RENT-ALL')

@section('content')
    <div class="space-y-10">
        <header>
            <h1 class="text-heading-2 text-primary-text">Dashboard</h1>
            <p class="mt-1 text-body text-secondary-text">
                Welcome back, {{ auth()->user()->full_name ?? auth()->user()->name }}. Here is an overview of your equipment and rental activity.
            </p>
        </header>

        <section aria-labelledby="listing-summary-title">
            <h2 id="listing-summary-title" class="text-heading-3 text-primary-text">Listing summary</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($listingCounts as $status => $count)
                    <x-ui.card>
                        <x-ui.badge :status="$status" />
                        <p class="mt-3 text-heading-2 font-bold text-primary-text">{{ $count }}</p>
                        <p class="mt-1 text-caption text-muted-text">listings</p>
                    </x-ui.card>
                @endforeach
            </div>
        </section>

        <section aria-labelledby="rental-summary-title">
            <h2 id="rental-summary-title" class="text-heading-3 text-primary-text">Rental summary</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($rentalCounts as $status => $count)
                    <x-ui.card>
                        <x-ui.badge :status="$status" />
                        <p class="mt-3 text-heading-2 font-bold text-primary-text">{{ $count }}</p>
                        <p class="mt-1 text-caption text-muted-text">rental records</p>
                    </x-ui.card>
                @endforeach
            </div>
        </section>

        <section aria-labelledby="recent-listings-title">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <h2 id="recent-listings-title" class="text-heading-3 text-primary-text">Recent listings</h2>
                <a href="{{ route('owner.listings.index') }}" class="text-body-small font-semibold text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-brand-700">
                    View all listings
                </a>
            </div>
            <x-ui.card padding="false" class="mt-4">
                @if ($recentListings->isEmpty())
                    <x-ui.empty-state
                        title="No listings yet"
                        description="Equipment you list will appear here once you create your first listing."
                    >
                        <x-slot:action>
                            <a href="{{ route('owner.listings.create') }}" class="inline-flex min-h-10 items-center justify-center rounded-md border border-transparent bg-brand-700 px-4 py-2 text-body-small font-semibold text-white hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                                Create listing
                            </a>
                        </x-slot:action>
                    </x-ui.empty-state>
                @else
                    <ul class="divide-y divide-border">
                        @foreach ($recentListings as $listing)
                            <li class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 px-5 py-4">
                                <div class="min-w-0">
                                    <p class="truncate text-body font-semibold text-primary-text">{{ $listing->equipment_name }}</p>
                                    <p class="mt-0.5 text-caption text-muted-text">Added {{ $listing->created_at->diffForHumans() }}</p>
                                </div>
                                <div class="flex shrink-0 items-center gap-3">
                                    @if ($listing->rental_price !== null)
                                        <span class="text-body-small font-semibold text-primary-text">
                                            Rp {{ number_format((float) $listing->rental_price, 0, ',', '.') }}/{{ $listing->rental_price_unit }}
                                        </span>
                                    @endif
                                    <x-ui.badge :status="$listing->status" />
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>
        </section>

        <section aria-labelledby="recent-rentals-title">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <h2 id="recent-rentals-title" class="text-heading-3 text-primary-text">Recent rental activity</h2>
                <div class="flex flex-wrap items-center gap-3">
                    @if ($recentRentals->isNotEmpty())
                        <p class="text-caption text-muted-text">Latest {{ $recentRentals->count() }} of {{ array_sum($rentalCounts) }}</p>
                    @endif
                    <a href="{{ route('owner.rentals.index') }}" class="text-body-small font-semibold text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-brand-700">
                        View all rental records
                    </a>
                </div>
            </div>
            <x-ui.card padding="false" class="mt-4">
                @if ($recentRentals->isEmpty())
                    <x-ui.empty-state
                        title="No rental records yet"
                        description="Rental activity you record will appear here."
                    >
                        <x-slot:action>
                            <a href="{{ route('owner.rentals.create') }}" class="inline-flex min-h-10 items-center justify-center rounded-md border border-transparent bg-brand-700 px-4 py-2 text-body-small font-semibold text-white hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                                Create rental record
                            </a>
                        </x-slot:action>
                    </x-ui.empty-state>
                @else
                    <ul class="divide-y divide-border">
                        @foreach ($recentRentals as $rental)
                            <li class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 px-5 py-4">
                                <div class="min-w-0">
                                    <p class="truncate text-body font-semibold text-primary-text">{{ $rental->equipment_name_snapshot }}</p>
                                    <p class="mt-0.5 text-caption text-muted-text">
                                        Rented by {{ $rental->renter_name }} · {{ $rental->start_date->format('j M Y') }} – {{ $rental->end_date->format('j M Y') }}
                                    </p>
                                </div>
                                <x-ui.badge :status="$rental->status" class="shrink-0" />
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>
        </section>
    </div>
@endsection