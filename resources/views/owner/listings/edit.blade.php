@extends('layouts.owner.app')

@section('title', 'Edit listing — RENT-ALL')

@section('content')
    <div class="space-y-8">
        <header class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-heading-2 text-primary-text">Edit listing</h1>
                <p class="mt-1 text-body text-secondary-text">Update {{ $listing->equipment_name }}.</p>
            </div>
            <a href="{{ route('owner.listings.show', $listing) }}" class="inline-flex min-h-10 items-center justify-center rounded-md border border-border bg-surface px-4 py-2 text-body-small font-semibold text-primary-text hover:bg-background focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                Back to listing
            </a>
        </header>

        @include('owner.listings._form', [
            'listing' => $listing,
            'action' => route('owner.listings.update', $listing),
            'method' => 'PUT',
            'submitLabel' => 'Save changes',
        ])
    </div>
@endsection