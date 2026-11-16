@extends('layouts.admin.app')

@section('title', $record->equipment_name_snapshot.' — RENT-ALL')

@section('content')
    @php
        $listing = $record->listing;
        $owner = $record->owner;
        $categoryPath = $listing?->category
            ? ($listing->category->parent !== null
                ? $listing->category->parent->name.' — '.$listing->category->name
                : $listing->category->name)
            : null;
        $regionPath = $listing?->region
            ? ($listing->region->parent !== null
                ? $listing->region->parent->name.' — '.$listing->region->name
                : $listing->region->name)
            : null;
    @endphp

    <div class="space-y-8">
        <header class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-heading-2 text-primary-text">{{ $record->equipment_name_snapshot }}</h1>
                    <x-ui.badge :status="$record->status" />
                </div>
                <p class="mt-1 text-body text-secondary-text">Historical rental record. Read-only — this record remains managed by its owner.</p>
            </div>
        </header>

        <a href="{{ route('admin.rentals.index') }}" class="inline-block text-body-small font-semibold text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-brand-700">
            &larr; Back to rental records
        </a>

        @if ($listing === null)
            <div class="rounded-md border border-border bg-background px-4 py-3 text-body-small text-secondary-text" role="status">
                <p class="font-semibold text-primary-text">Original listing has been permanently deleted.</p>
                <p class="mt-1">This historical record is preserved with the equipment name captured when the record was created.</p>
            </div>
        @endif

        <x-ui.card>
            <x-slot:header>
                <h2 class="text-heading-3 text-primary-text">Equipment information</h2>
            </x-slot:header>

            <dl class="grid gap-x-8 gap-y-5 sm:grid-cols-2">
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Equipment name</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $record->equipment_name_snapshot }}</dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Listing ID</dt>
                    <dd class="mt-1 text-body text-primary-text">
                        @if ($listing)
                            <a href="{{ route('admin.listings.show', $listing) }}" class="font-semibold text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-brand-700">
                                #{{ $listing->id }}
                            </a>
                        @else
                            <span class="text-muted-text">Deleted</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Current listing status</dt>
                    <dd class="mt-1">
                        @if ($listing)
                            <x-ui.badge :status="$listing->status" />
                        @else
                            <span class="text-body text-muted-text">Not available</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Category</dt>
                    <dd class="mt-1 text-body text-primary-text">
                        @if ($categoryPath)
                            {{ $categoryPath }}
                        @else
                            <span class="text-muted-text">Not available</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Region</dt>
                    <dd class="mt-1 text-body text-primary-text">
                        @if ($regionPath)
                            {{ $regionPath }}
                        @else
                            <span class="text-muted-text">Not available</span>
                        @endif
                    </dd>
                </div>
            </dl>
        </x-ui.card>

        <x-ui.card>
            <x-slot:header>
                <h2 class="text-heading-3 text-primary-text">Renter information</h2>
            </x-slot:header>

            <dl class="grid gap-x-8 gap-y-5 sm:grid-cols-2">
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Renter name</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $record->renter_name }}</dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">WhatsApp</dt>
                    <dd class="mt-1 text-body text-primary-text">
                        @if ($record->renter_whatsapp)
                            {{ $record->renter_whatsapp }}
                        @else
                            <span class="text-muted-text">Not provided</span>
                        @endif
                    </dd>
                </div>
            </dl>
        </x-ui.card>

        <x-ui.card>
            <x-slot:header>
                <h2 class="text-heading-3 text-primary-text">Rental period</h2>
            </x-slot:header>

            <dl class="grid gap-x-8 gap-y-5 sm:grid-cols-2">
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Start date</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $record->start_date->format('j M Y') }}</dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">End date</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $record->end_date->format('j M Y') }}</dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Status</dt>
                    <dd class="mt-1"><x-ui.badge :status="$record->status" /></dd>
                </div>
            </dl>
        </x-ui.card>

        <x-ui.card>
            <x-slot:header>
                <h2 class="text-heading-3 text-primary-text">Additional information</h2>
            </x-slot:header>

            <dl class="grid gap-x-8 gap-y-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <dt class="text-caption font-semibold uppercase text-muted-text">Notes</dt>
                    <dd class="mt-1 whitespace-pre-line text-body text-primary-text">
                        @if ($record->notes)
                            {{ $record->notes }}
                        @else
                            <span class="text-muted-text">No notes</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Created</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $record->created_at->format('j M Y, H:i') }}</dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Last updated</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $record->updated_at->format('j M Y, H:i') }}</dd>
                </div>
            </dl>
        </x-ui.card>

        <x-ui.card>
            <x-slot:header>
                <h2 class="text-heading-3 text-primary-text">Owner information</h2>
            </x-slot:header>

            @if ($owner)
                <dl class="grid gap-x-8 gap-y-5 sm:grid-cols-2">
                    <div>
                        <dt class="text-caption font-semibold uppercase text-muted-text">Full name</dt>
                        <dd class="mt-1 text-body text-primary-text">{{ $owner->full_name ?? $owner->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-caption font-semibold uppercase text-muted-text">Username</dt>
                        <dd class="mt-1 text-body text-primary-text">{{ '@'.$owner->username }}</dd>
                    </div>
                    <div>
                        <dt class="text-caption font-semibold uppercase text-muted-text">Account status</dt>
                        <dd class="mt-1"><x-ui.badge :status="$owner->status" /></dd>
                    </div>
                    <div>
                        <dt class="text-caption font-semibold uppercase text-muted-text">Member since</dt>
                        <dd class="mt-1 text-body text-primary-text">{{ $owner->created_at->format('j M Y') }}</dd>
                    </div>
                </dl>
            @else
                <p class="text-body-small text-secondary-text">Owner information is unavailable for this record.</p>
            @endif
        </x-ui.card>
    </div>
@endsection