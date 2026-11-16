@extends('layouts.owner.app')

@section('title', 'Rental records — RENT-ALL')

@section('content')
    @php
        $statusOptions = [
            'planned' => 'Planned',
            'ongoing' => 'Ongoing',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
        ];
        $search = is_string(request('search')) ? request('search') : '';
        $hasFilters = request()->filled('search') || request()->filled('status');
    @endphp

    <div class="space-y-8">
        <header class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-heading-2 text-primary-text">Rental records</h1>
                <p class="mt-1 text-body text-secondary-text">Track who rents your equipment and manage each rental manually.</p>
            </div>
            <a href="{{ route('owner.rentals.create') }}" class="inline-flex min-h-10 items-center justify-center rounded-md border border-transparent bg-brand-700 px-4 py-2 text-body-small font-semibold text-white hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                New rental record
            </a>
        </header>

        <form method="GET" action="{{ route('owner.rentals.index') }}" class="flex flex-wrap items-end gap-3">
            <div class="min-w-56 flex-1">
                <label for="search" class="block text-body-small font-semibold text-primary-text">Search</label>
                <input
                    type="search"
                    id="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Equipment, renter, or WhatsApp"
                    class="mt-1 block min-h-10 w-full rounded-md border border-border bg-surface px-3 py-2 text-body-small text-primary-text placeholder:text-muted-text focus:border-brand-700 focus:outline-none"
                >
            </div>
            <div>
                <label for="status" class="block text-body-small font-semibold text-primary-text">Status</label>
                <select
                    id="status"
                    name="status"
                    class="mt-1 block min-h-10 rounded-md border border-border bg-surface px-3 py-2 text-body-small text-primary-text focus:border-brand-700 focus:outline-none"
                >
                    <option value="">All statuses</option>
                    @foreach ($statusOptions as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <x-ui.button type="submit" variant="secondary">Filter</x-ui.button>
            @if ($hasFilters)
                <a href="{{ route('owner.rentals.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-md px-3 py-2 text-body-small font-semibold text-secondary-text hover:bg-background focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                    Reset
                </a>
            @endif
        </form>

        <x-ui.card padding="false">
            @if ($records->isEmpty())
                @if ($hasFilters)
                    <x-ui.empty-state
                        title="No matching rental records"
                        description="Try a different search term or status filter."
                    >
                        <x-slot:action>
                            <a href="{{ route('owner.rentals.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-md border border-border bg-surface px-4 py-2 text-body-small font-semibold text-primary-text hover:bg-background focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                                Clear filters
                            </a>
                        </x-slot:action>
                    </x-ui.empty-state>
                @else
                    <x-ui.empty-state
                        title="No rental records yet"
                        description="Record your first rental to start tracking your equipment history."
                    >
                        <x-slot:action>
                            <a href="{{ route('owner.rentals.create') }}" class="inline-flex min-h-10 items-center justify-center rounded-md border border-transparent bg-brand-700 px-4 py-2 text-body-small font-semibold text-white hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                                New rental record
                            </a>
                        </x-slot:action>
                    </x-ui.empty-state>
                @endif
            @else
                <ul class="divide-y divide-border">
                    @foreach ($records as $record)
                        <li class="flex flex-wrap items-center gap-4 px-5 py-4">
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('owner.rentals.show', $record) }}" class="block truncate text-body font-semibold text-primary-text hover:text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-brand-700">
                                    {{ $record->equipment_name_snapshot }}
                                </a>
                                <p class="mt-0.5 text-caption text-muted-text">
                                    Rented by {{ $record->renter_name }}@if ($record->renter_whatsapp) · {{ $record->renter_whatsapp }}@endif
                                </p>
                                <p class="mt-0.5 text-caption text-muted-text">
                                    {{ $record->start_date->format('j M Y') }} – {{ $record->end_date->format('j M Y') }} · Added {{ $record->created_at->diffForHumans() }}
                                </p>
                            </div>

                            <div class="flex shrink-0 items-center gap-3">
                                <x-ui.badge :status="$record->status" />
                                <a href="{{ route('owner.rentals.show', $record) }}" class="inline-flex min-h-10 items-center justify-center rounded-md border border-border bg-surface px-3 py-2 text-body-small font-semibold text-primary-text hover:bg-background focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                                    View
                                </a>
                                <a href="{{ route('owner.rentals.edit', $record) }}" class="inline-flex min-h-10 items-center justify-center rounded-md border border-border bg-surface px-3 py-2 text-body-small font-semibold text-primary-text hover:bg-background focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                                    Edit
                                </a>
                            </div>
                        </li>
                    @endforeach
                </ul>

                @if ($records->hasPages())
                    <div class="px-5 py-4">
                        <x-ui.pagination :paginator="$records" />
                    </div>
                @endif
            @endif
        </x-ui.card>
    </div>
@endsection