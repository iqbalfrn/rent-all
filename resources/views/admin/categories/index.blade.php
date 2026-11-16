@extends('layouts.admin.app')

@section('title', 'Category management — RENT-ALL')

@section('content')
    @php
        $search = is_string(request('search')) ? request('search') : '';
        $hasFilters = request()->filled('search') || request()->filled('status') || request()->filled('hierarchy');
    @endphp

    <div class="space-y-8">
        <header class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-heading-2 text-primary-text">Category management</h1>
                <p class="mt-1 text-body text-secondary-text">Organize equipment categories in a two-level hierarchy.</p>
            </div>
            <a href="{{ route('admin.categories.create') }}" class="inline-flex min-h-10 items-center justify-center rounded-md border border-transparent bg-brand-700 px-4 py-2 text-body-small font-semibold text-white hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                New category
            </a>
        </header>

        <form method="GET" action="{{ route('admin.categories.index') }}" class="flex flex-wrap items-end gap-3">
            <div class="min-w-56 flex-1">
                <label for="search" class="block text-body-small font-semibold text-primary-text">Search</label>
                <input
                    type="search"
                    id="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Name or slug"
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
                    <option value="active" @selected(request('status') === 'active')>Active</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                </select>
            </div>
            <div>
                <label for="hierarchy" class="block text-body-small font-semibold text-primary-text">Level</label>
                <select
                    id="hierarchy"
                    name="hierarchy"
                    class="mt-1 block min-h-10 rounded-md border border-border bg-surface px-3 py-2 text-body-small text-primary-text focus:border-brand-700 focus:outline-none"
                >
                    <option value="">All levels</option>
                    <option value="parent" @selected(request('hierarchy') === 'parent')>Parent categories</option>
                    <option value="child" @selected(request('hierarchy') === 'child')>Child categories</option>
                </select>
            </div>
            <x-ui.button type="submit" variant="secondary">Filter</x-ui.button>
            @if ($hasFilters)
                <a href="{{ route('admin.categories.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-md px-3 py-2 text-body-small font-semibold text-secondary-text hover:bg-background focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                    Reset
                </a>
            @endif
        </form>

        <x-ui.card padding="false">
            @if ($categories->isEmpty())
                @if ($hasFilters)
                    <x-ui.empty-state
                        title="No matching categories"
                        description="Try a different search term, status, or level filter."
                    >
                        <x-slot:action>
                            <a href="{{ route('admin.categories.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-md border border-border bg-surface px-4 py-2 text-body-small font-semibold text-primary-text hover:bg-background focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                                Clear filters
                            </a>
                        </x-slot:action>
                    </x-ui.empty-state>
                @else
                    <x-ui.empty-state
                        title="No categories yet"
                        description="Create the first equipment category to get started."
                    >
                        <x-slot:action>
                            <a href="{{ route('admin.categories.create') }}" class="inline-flex min-h-10 items-center justify-center rounded-md border border-transparent bg-brand-700 px-4 py-2 text-body-small font-semibold text-white hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                                New category
                            </a>
                        </x-slot:action>
                    </x-ui.empty-state>
                @endif
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[48rem] text-left text-body-small">
                        <thead>
                            <tr class="border-b border-border text-caption uppercase text-muted-text">
                                <th scope="col" class="px-5 py-3 font-semibold">Name</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Slug</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Status</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Listings</th>
                                <th scope="col" class="px-5 py-3"><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @foreach ($categories as $category)
                                <tr class="hover:bg-background">
                                    <td class="px-5 py-3">
                                        <a href="{{ route('admin.categories.show', $category) }}" class="font-semibold text-primary-text hover:text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-brand-700">
                                            {{ $category->name }}
                                        </a>
                                        @if ($category->parent !== null)
                                            <p class="mt-0.5 text-caption text-muted-text">Under {{ $category->parent->name }}</p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 text-secondary-text">{{ $category->slug }}</td>
                                    <td class="px-5 py-3">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <x-ui.badge :status="$category->status" />
                                            @if ($category->status === 'active' && ! $category->isEffectivelyActive())
                                                <x-ui.badge variant="warning">Parent inactive</x-ui.badge>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-5 py-3 text-secondary-text">{{ $category->listings_count }}</td>
                                    <td class="px-5 py-3 text-right">
                                        <a href="{{ route('admin.categories.show', $category) }}" class="inline-flex min-h-10 items-center justify-center rounded-md border border-border bg-surface px-3 py-2 text-body-small font-semibold text-primary-text hover:bg-background focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                                            View
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($categories->hasPages())
                    <div class="px-5 py-4">
                        <x-ui.pagination :paginator="$categories" />
                    </div>
                @endif
            @endif
        </x-ui.card>
    </div>
@endsection