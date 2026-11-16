@extends('layouts.public')

@section('title', 'Equipment catalog — RENT-ALL')

@section('content')
    @php
        $hasFilters = $current['search'] !== '' || $current['category'] > 0 || $current['region'] > 0 || $current['sort'] !== 'newest';
    @endphp

    <div class="space-y-8">
        <header>
            <h1 class="text-heading-2 text-primary-text">Equipment catalog</h1>
            <p class="mt-1 text-body text-secondary-text">Browse equipment offered by local owners and find what your project needs.</p>
        </header>

        <form
            method="GET"
            action="{{ route('catalog.index') }}"
            class="flex flex-wrap items-end gap-3"
            aria-label="Search and filter equipment"
            x-data="{
                catRoot: {{ Js::from($selected['category']['root']) }},
                catChild: {{ Js::from($selected['category']['child']) }},
                regRoot: {{ Js::from($selected['region']['root']) }},
                regChild: {{ Js::from($selected['region']['child']) }},
                catGroups: {{ Js::from($groups['categories']) }},
                regGroups: {{ Js::from($groups['regions']) }},
            }"
        >
            <div class="min-w-56 flex-1">
                <label for="search" class="block text-body-small font-semibold text-primary-text">Search</label>
                <input
                    type="search"
                    id="search"
                    name="search"
                    value="{{ $current['search'] }}"
                    placeholder="Search by tool or task"
                    class="mt-1 block min-h-10 w-full rounded-md border border-border bg-surface px-3 py-2 text-body-small text-primary-text placeholder:text-muted-text focus:border-brand-700 focus:outline-none"
                >
            </div>
            <div>
                <label for="category-root" class="block text-body-small font-semibold text-primary-text">Category</label>
                <select
                    id="category-root"
                    x-model="catRoot"
                    @change="catChild = ''"
                    class="mt-1 block min-h-10 rounded-md border border-border bg-surface px-3 py-2 text-body-small text-primary-text focus:border-brand-700 focus:outline-none"
                >
                    <option value="">All categories</option>
                    <template x-for="group in catGroups" :key="group.id">
                        <option :value="group.id" x-text="group.name"></option>
                    </template>
                </select>
            </div>
            <div x-show="catRoot !== ''" x-cloak>
                <label for="category-child" class="block text-body-small font-semibold text-primary-text">Subcategory</label>
                <select
                    id="category-child"
                    x-model="catChild"
                    class="mt-1 block min-h-10 rounded-md border border-border bg-surface px-3 py-2 text-body-small text-primary-text focus:border-brand-700 focus:outline-none"
                >
                    <option value="">All subcategories</option>
                    <template x-for="child in catGroups.find(group => String(group.id) === catRoot)?.children ?? []" :key="child.id">
                        <option :value="child.id" x-text="child.name"></option>
                    </template>
                </select>
            </div>
            <input type="hidden" name="category" :value="catChild || catRoot" :disabled="catRoot === ''">
            <div>
                <label for="region-root" class="block text-body-small font-semibold text-primary-text">Region</label>
                <select
                    id="region-root"
                    x-model="regRoot"
                    @change="regChild = ''"
                    class="mt-1 block min-h-10 rounded-md border border-border bg-surface px-3 py-2 text-body-small text-primary-text focus:border-brand-700 focus:outline-none"
                >
                    <option value="">All regions</option>
                    <template x-for="group in regGroups" :key="group.id">
                        <option :value="group.id" x-text="group.name"></option>
                    </template>
                </select>
            </div>
            <div x-show="regRoot !== ''" x-cloak>
                <label for="region-child" class="block text-body-small font-semibold text-primary-text">Subregion</label>
                <select
                    id="region-child"
                    x-model="regChild"
                    class="mt-1 block min-h-10 rounded-md border border-border bg-surface px-3 py-2 text-body-small text-primary-text focus:border-brand-700 focus:outline-none"
                >
                    <option value="">All subregions</option>
                    <template x-for="child in regGroups.find(group => String(group.id) === regRoot)?.children ?? []" :key="child.id">
                        <option :value="child.id" x-text="child.name"></option>
                    </template>
                </select>
            </div>
            <input type="hidden" name="region" :value="regChild || regRoot" :disabled="regRoot === ''">
            <div>
                <label for="sort" class="block text-body-small font-semibold text-primary-text">Sort by</label>
                <select
                    id="sort"
                    name="sort"
                    class="mt-1 block min-h-10 rounded-md border border-border bg-surface px-3 py-2 text-body-small text-primary-text focus:border-brand-700 focus:outline-none"
                >
                    @foreach ($sorts as $value => $label)
                        <option value="{{ $value }}" @selected($current['sort'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <x-ui.button type="submit">Search</x-ui.button>
            @if ($hasFilters)
                <a href="{{ route('catalog.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-md px-3 py-2 text-body-small font-semibold text-secondary-text hover:bg-background focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                    Reset
                </a>
            @endif
        </form>

        @if ($listings->isEmpty())
            <x-ui.card padding="false">
                <x-ui.empty-state
                    title="No equipment found"
                    description="Try a different search term or clear the filters to see more equipment."
                >
                    @if ($hasFilters)
                        <x-slot:action>
                            <a href="{{ route('catalog.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-md border border-border bg-surface px-4 py-2 text-body-small font-semibold text-primary-text hover:bg-background focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                                Clear filters
                            </a>
                        </x-slot:action>
                    @endif
                </x-ui.empty-state>
            </x-ui.card>
        @else
            <p class="text-body-small text-secondary-text" role="status">
                {{ $listings->total() }} {{ Str::plural('listing', $listings->total()) }} available
            </p>

            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($listings as $listing)
                    @include('catalog._card', ['listing' => $listing])
                @endforeach
            </div>

            <x-ui.pagination :paginator="$listings" />
        @endif
    </div>
@endsection