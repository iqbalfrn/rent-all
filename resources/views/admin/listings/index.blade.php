@extends('layouts.admin.app')

@section('title', 'Listing management — RENT-ALL')

@section('content')
    @php
        $search = is_string(request('search')) ? request('search') : '';
        $hasFilters = request()->filled('search') || request()->filled('status') || request()->filled('category') || request()->filled('region');
        $statusOptions = [
            'published' => 'Published',
            'unavailable' => 'Unavailable',
            'archived' => 'Archived',
            'suspended' => 'Suspended',
        ];
    @endphp

    <div class="space-y-8">
        <header class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-heading-2 text-primary-text">Listing management</h1>
                <p class="mt-1 text-body text-secondary-text">Moderate equipment listings across all owners.</p>
            </div>
        </header>

        <form method="GET" action="{{ route('admin.listings.index') }}" class="flex flex-wrap items-end gap-3">
            <div class="min-w-56 flex-1">
                <label for="search" class="block text-body-small font-semibold text-primary-text">Search</label>
                <input
                    type="search"
                    id="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Equipment name or owner"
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
                <label for="category" class="block text-body-small font-semibold text-primary-text">Category</label>
                <select
                    id="category"
                    name="category"
                    class="mt-1 block min-h-10 rounded-md border border-border bg-surface px-3 py-2 text-body-small text-primary-text focus:border-brand-700 focus:outline-none"
                >
                    <option value="">All categories</option>
                    @foreach ($filters['categories'] as $id => $name)
                        <option value="{{ $id }}" @selected(request('category') === (string) $id)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="region" class="block text-body-small font-semibold text-primary-text">Region</label>
                <select
                    id="region"
                    name="region"
                    class="mt-1 block min-h-10 rounded-md border border-border bg-surface px-3 py-2 text-body-small text-primary-text focus:border-brand-700 focus:outline-none"
                >
                    <option value="">All regions</option>
                    @foreach ($filters['regions'] as $id => $name)
                        <option value="{{ $id }}" @selected(request('region') === (string) $id)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <x-ui.button type="submit" variant="secondary">Filter</x-ui.button>
            @if ($hasFilters)
                <a href="{{ route('admin.listings.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-md px-3 py-2 text-body-small font-semibold text-secondary-text hover:bg-background focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                    Reset
                </a>
            @endif
        </form>

        <x-ui.card padding="false">
            @if ($listings->isEmpty())
                @if ($hasFilters)
                    <x-ui.empty-state
                        title="No matching listings"
                        description="Try a different search term, status, category, or region filter."
                    >
                        <x-slot:action>
                            <a href="{{ route('admin.listings.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-md border border-border bg-surface px-4 py-2 text-body-small font-semibold text-primary-text hover:bg-background focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                                Clear filters
                            </a>
                        </x-slot:action>
                    </x-ui.empty-state>
                @else
                    <x-ui.empty-state
                        title="No listings yet"
                        description="Equipment listings created by owners will appear here."
                    />
                @endif
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[64rem] text-left text-body-small">
                        <thead>
                            <tr class="border-b border-border text-caption uppercase text-muted-text">
                                <th scope="col" class="px-5 py-3 font-semibold">Equipment</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Owner</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Category</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Region</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Status</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Created</th>
                                <th scope="col" class="px-5 py-3"><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @foreach ($listings as $listing)
                                @php $primaryImage = $listing->images->first(); @endphp
                                <tr class="hover:bg-background">
                                    <td class="px-5 py-3">
                                        <div class="flex items-center gap-3">
                                            <div class="h-12 w-12 shrink-0 overflow-hidden rounded-md border border-border bg-background">
                                                @if ($primaryImage)
                                                    <img
                                                        src="{{ Storage::disk(config('filesystems.listing_images_disk'))->url($primaryImage->image_path) }}"
                                                        alt="{{ $listing->equipment_name }}"
                                                        class="h-full w-full object-cover"
                                                        loading="lazy"
                                                        width="48"
                                                        height="48"
                                                    >
                                                @else
                                                    <div class="flex h-full w-full items-center justify-center text-caption text-muted-text">No photo</div>
                                                @endif
                                            </div>
                                            <a href="{{ route('admin.listings.show', $listing) }}" class="font-semibold text-primary-text hover:text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-brand-700">
                                                {{ $listing->equipment_name }}
                                            </a>
                                        </div>
                                    </td>
                                    <td class="px-5 py-3 text-secondary-text">
                                        <span class="block font-semibold text-primary-text">{{ $listing->owner->full_name ?? $listing->owner->name }}</span>
                                        <span class="block text-caption text-muted-text">{{ '@'.$listing->owner->username }}</span>
                                    </td>
                                    <td class="px-5 py-3 text-secondary-text">{{ $listing->category->name }}</td>
                                    <td class="px-5 py-3 text-secondary-text">{{ $listing->region->name }}</td>
                                    <td class="px-5 py-3"><x-ui.badge :status="$listing->status" /></td>
                                    <td class="px-5 py-3 text-secondary-text">{{ $listing->created_at->format('j M Y') }}</td>
                                    <td class="px-5 py-3 text-right">
                                        <a href="{{ route('admin.listings.show', $listing) }}" class="inline-flex min-h-10 items-center justify-center rounded-md border border-border bg-surface px-3 py-2 text-body-small font-semibold text-primary-text hover:bg-background focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                                            View
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($listings->hasPages())
                    <div class="px-5 py-4">
                        <x-ui.pagination :paginator="$listings" />
                    </div>
                @endif
            @endif
        </x-ui.card>
    </div>
@endsection