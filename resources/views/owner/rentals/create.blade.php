@extends('layouts.owner.app')

@section('title', 'New rental record — RENT-ALL')

@section('content')
    <div class="space-y-8">
        <header class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-heading-2 text-primary-text">New rental record</h1>
                <p class="mt-1 text-body text-secondary-text">Record a rental of your equipment. The equipment name is captured automatically and kept as history.</p>
            </div>
            <a href="{{ route('owner.rentals.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-md border border-border bg-surface px-4 py-2 text-body-small font-semibold text-primary-text hover:bg-background focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                Back to rental records
            </a>
        </header>

        @include('owner.rentals._form', [
            'record' => null,
            'action' => route('owner.rentals.store'),
            'method' => 'POST',
            'submitLabel' => 'Create record',
        ])
    </div>
@endsection