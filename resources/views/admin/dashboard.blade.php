@extends('layouts.admin.app')

@section('title', 'Admin dashboard — RENT-ALL')

@section('content')
    <div class="space-y-10">
        <header>
            <h1 class="text-heading-2 text-primary-text">Admin dashboard</h1>
            <p class="mt-1 text-body text-secondary-text">
                Welcome back, {{ auth()->user()->full_name ?? auth()->user()->name }}. Here is a platform-wide overview.
            </p>
        </header>

        <section aria-labelledby="overview-title">
            <h2 id="overview-title" class="text-heading-3 text-primary-text">Overview</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <x-ui.card>
                    <p class="text-caption font-semibold uppercase text-muted-text">Total owners</p>
                    <p class="mt-2 text-heading-2 font-bold text-primary-text">{{ $totalOwners }}</p>
                </x-ui.card>
                <x-ui.card>
                    <p class="text-caption font-semibold uppercase text-muted-text">Active owners</p>
                    <p class="mt-2 text-heading-2 font-bold text-primary-text">{{ $activeOwners }}</p>
                </x-ui.card>
                <x-ui.card>
                    <p class="text-caption font-semibold uppercase text-muted-text">Inactive owners</p>
                    <p class="mt-2 text-heading-2 font-bold text-primary-text">{{ $inactiveOwners }}</p>
                </x-ui.card>
                <x-ui.card>
                    <p class="text-caption font-semibold uppercase text-muted-text">Total listings</p>
                    <p class="mt-2 text-heading-2 font-bold text-primary-text">{{ $totalListings }}</p>
                </x-ui.card>
                <x-ui.card>
                    <p class="text-caption font-semibold uppercase text-muted-text">Total rental records</p>
                    <p class="mt-2 text-heading-2 font-bold text-primary-text">{{ $totalRentals }}</p>
                </x-ui.card>
            </div>
        </section>

        <section aria-labelledby="listing-status-title">
            <h2 id="listing-status-title" class="text-heading-3 text-primary-text">Listings by status</h2>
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

        <section aria-labelledby="recent-activity-title">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <h2 id="recent-activity-title" class="text-heading-3 text-primary-text">Recent audit activities</h2>
                @if ($recentActivities->isNotEmpty())
                    <p class="text-caption text-muted-text">Latest {{ $recentActivities->count() }} activities</p>
                @endif
            </div>
            <x-ui.card padding="false" class="mt-4">
                @if ($recentActivities->isEmpty())
                    <x-ui.empty-state
                        title="No audit activities yet"
                        description="Administrative and owner actions will appear here as they are recorded."
                    />
                @else
                    <ul class="divide-y divide-border">
                        @foreach ($recentActivities as $activity)
                            <li class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 px-5 py-4">
                                <div class="min-w-0">
                                    <p class="truncate text-body font-semibold text-primary-text">
                                        {{ ucfirst(str_replace(['.', '_'], ' ', $activity->action)) }}
                                    </p>
                                    <p class="mt-0.5 text-caption text-muted-text">
                                        by {{ $activity->actor_username !== '' ? $activity->actor_username : 'unknown' }} ({{ $activity->actor_role }})
                                        @if ($activity->target_type && $activity->target_id)
                                            · {{ class_basename($activity->target_type) }} #{{ $activity->target_id }}
                                        @endif
                                    </p>
                                </div>
                                <p class="shrink-0 text-caption text-muted-text">{{ $activity->created_at->diffForHumans() }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>
        </section>
    </div>
@endsection