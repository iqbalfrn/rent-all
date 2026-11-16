@extends('layouts.admin.app')

@section('title', 'Rental records — RENT-ALL')

@section('content')
    @php
        $search = is_string(request('search')) ? request('search') : '';
        $hasFilters = request()->filled('search') || request()->filled('status') || request()->filled('owner');
        $statusOptions = [
            'planned' => 'Planned',
            'ongoing' => 'Ongoing',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
        ];
    @endphp

    <div class="space-y-8">
        <header class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-heading-2 text-primary-text">Rental records</h1>
                <p class="mt-1 text-body text-secondary-text">Inspect historical rental records across all owners. Records are read-only and remain managed by their owners.</p>
            </div>
        </header>

        <form method="GET" action="{{ route('admin.rentals.index') }}" class="flex flex-wrap items-end gap-3">
            <div class="min-w-56 flex-1">
                <label for="search" class="block text-body-small font-semibold text-primary-text">Search</label>
                <input
                    type="search"
                    id="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Equipment, renter, WhatsApp, or owner"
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
            <div>
                <label for="owner" class="block text-body-small font-semibold text-primary-text">Owner</label>
                <select
                    id="owner"
                    name="owner"
                    class="mt-1 block max-w-64 min-h-10 rounded-md border border-border bg-surface px-3 py-2 text-body-small text-primary-text focus:border-brand-700 focus:outline-none"
                >
                    <option value="">All owners</option>
                    @foreach ($owners as $id => $label)
                        <option value="{{ $id }}" @selected(request('owner') === (string) $id)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <x-ui.button type="submit" variant="secondary">Filter</x-ui.button>
            @if ($hasFilters)
                <a href="{{ route('admin.rentals.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-md px-3 py-2 text-body-small font-semibold text-secondary-text hover:bg-background focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                    Reset
                </a>
            @endif
        </form>

        <x-ui.card padding="false">
            @if ($records->isEmpty())
                @if ($hasFilters)
                    <x-ui.empty-state
                        title="No matching rental records"
                        description="Try a different search term, status, or owner filter."
                    >
                        <x-slot:action>
                            <a href="{{ route('admin.rentals.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-md border border-border bg-surface px-4 py-2 text-body-small font-semibold text-primary-text hover:bg-background focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                                Clear filters
                            </a>
                        </x-slot:action>
                    </x-ui.empty-state>
                @else
                    <x-ui.empty-state
                        title="No rental records yet"
                        description="Rental records created by owners will appear here."
                    />
                @endif
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[72rem] text-left text-body-small">
                        <thead>
                            <tr class="border-b border-border text-caption uppercase text-muted-text">
                                <th scope="col" class="px-5 py-3 font-semibold">Equipment</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Renter</th>
                                <th scope="col" class="px-5 py-3 font-semibold">WhatsApp</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Owner</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Rental period</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Status</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Created</th>
                                <th scope="col" class="px-5 py-3"><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @foreach ($records as $record)
                                <tr class="hover:bg-background">
                                    <td class="px-5 py-3">
                                        <a href="{{ route('admin.rentals.show', $record) }}" class="font-semibold text-primary-text hover:text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-brand-700">
                                            {{ $record->equipment_name_snapshot }}
                                        </a>
                                    </td>
                                    <td class="px-5 py-3 text-secondary-text">{{ $record->renter_name }}</td>
                                    <td class="px-5 py-3 text-secondary-text">
                                        @if ($record->renter_whatsapp)
                                            {{ $record->renter_whatsapp }}
                                        @else
                                            <span class="text-muted-text">Not provided</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 text-secondary-text">
                                        @if ($record->owner)
                                            <span class="block font-semibold text-primary-text">{{ $record->owner->full_name ?? $record->owner->name }}</span>
                                            <span class="block text-caption text-muted-text">{{ '@'.$record->owner->username }}</span>
                                        @else
                                            <span class="text-muted-text">Unavailable</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 text-secondary-text">
                                        {{ $record->start_date->format('j M Y') }} &ndash; {{ $record->end_date->format('j M Y') }}
                                    </td>
                                    <td class="px-5 py-3"><x-ui.badge :status="$record->status" /></td>
                                    <td class="px-5 py-3 text-secondary-text">{{ $record->created_at->format('j M Y') }}</td>
                                    <td class="px-5 py-3 text-right">
                                        <a href="{{ route('admin.rentals.show', $record) }}" class="inline-flex min-h-10 items-center justify-center rounded-md border border-border bg-surface px-3 py-2 text-body-small font-semibold text-primary-text hover:bg-background focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                                            View
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($records->hasPages())
                    <div class="px-5 py-4">
                        <x-ui.pagination :paginator="$records" />
                    </div>
                @endif
            @endif
        </x-ui.card>
    </div>
@endsection