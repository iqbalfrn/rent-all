@extends('layouts.admin.app')

@section('title', 'Region details — RENT-ALL')

@section('content')
    <div class="space-y-8">
        <header class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-heading-2 text-primary-text">{{ $region->name }}</h1>
                <p class="mt-1 text-body text-secondary-text">{{ $region->slug }}</p>
            </div>
            <div class="flex shrink-0 flex-wrap items-center gap-1.5">
                <x-ui.badge :status="$region->status" />
                @if ($region->status === 'active' && ! $region->isEffectivelyActive())
                    <x-ui.badge variant="warning">Parent inactive</x-ui.badge>
                @endif
            </div>
        </header>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('admin.regions.index') }}" class="inline-block text-body-small font-semibold text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-brand-700">
                &larr; Back to regions
            </a>
            <a href="{{ route('admin.regions.edit', $region) }}" class="inline-flex min-h-10 items-center justify-center rounded-md border border-border bg-surface px-4 py-2 text-body-small font-semibold text-primary-text hover:bg-background focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                Edit region
            </a>
        </div>

        @if (! $region->isEffectivelyActive())
            <div class="rounded-md border border-warning/30 bg-warning/10 px-4 py-3 text-body-small text-warning" role="alert">
                @if ($region->status === 'inactive')
                    This region is inactive and cannot be selected for new or edited listings.
                @else
                    This region is individually active, but its parent is inactive, so it is effectively unavailable for listings.
                @endif
                Existing listings keep their region reference.
            </div>
        @endif

        <x-ui.card>
            <x-slot:header>
                <h2 class="text-heading-3 text-primary-text">Region actions</h2>
            </x-slot:header>

            @if ($errors->any())
                <div class="mb-4 rounded-md border border-danger/30 bg-danger/10 px-4 py-3 text-body-small text-danger" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            @if ($region->status === 'active')
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <p class="max-w-prose text-body-small text-secondary-text">
                        Deactivation hides this region from owner listing forms.
                        @if ($region->children->isNotEmpty())
                            Its sub-regions become effectively unavailable too, even if they stay individually active.
                        @endif
                        Existing listings and rental history are preserved.
                    </p>
                    <x-ui.modal title="Deactivate region" size="sm" destructive>
                        <x-slot:trigger>
                            <span class="inline-flex min-h-10 items-center justify-center rounded-md border border-transparent bg-danger px-4 py-2 text-body-small font-semibold text-white hover:bg-danger/90">
                                Deactivate
                            </span>
                        </x-slot:trigger>
                        <form method="POST" action="{{ route('admin.regions.deactivate', $region) }}" class="space-y-4">
                            @csrf
                            @method('PATCH')
                            <p>
                                Deactivate <span class="font-semibold text-primary-text">{{ $region->name }}</span>?
                                It will no longer be selectable for new or edited listings. Existing listings keep this region.
                            </p>
                            <div class="flex justify-end gap-2">
                                <x-ui.button type="button" variant="secondary" x-on:click="close()">Cancel</x-ui.button>
                                <x-ui.button type="submit" variant="danger">Deactivate region</x-ui.button>
                            </div>
                        </form>
                    </x-ui.modal>
                </div>
            @else
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <p class="max-w-prose text-body-small text-secondary-text">
                        This region is inactive. Reactivation makes it selectable again
                        @if ($region->parent !== null)
                            once its parent is also active
                        @endif
                        . Existing listings are not modified.
                    </p>
                    <x-ui.modal title="Activate region" size="sm">
                        <x-slot:trigger>
                            <span class="inline-flex min-h-10 items-center justify-center rounded-md border border-transparent bg-brand-700 px-4 py-2 text-body-small font-semibold text-white hover:bg-brand-800">
                                Activate
                            </span>
                        </x-slot:trigger>
                        <form method="POST" action="{{ route('admin.regions.activate', $region) }}" class="space-y-4">
                            @csrf
                            @method('PATCH')
                            <p>
                                Activate <span class="font-semibold text-primary-text">{{ $region->name }}</span>?
                                It becomes selectable for listings again.
                            </p>
                            <div class="flex justify-end gap-2">
                                <x-ui.button type="button" variant="secondary" x-on:click="close()">Cancel</x-ui.button>
                                <x-ui.button type="submit" variant="primary">Activate region</x-ui.button>
                            </div>
                        </form>
                    </x-ui.modal>
                </div>
            @endif
        </x-ui.card>

        <x-ui.card>
            <x-slot:header>
                <h2 class="text-heading-3 text-primary-text">Region information</h2>
            </x-slot:header>

            <dl class="grid gap-x-8 gap-y-5 sm:grid-cols-2">
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Name</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $region->name }}</dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Slug</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $region->slug }}</dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Parent region</dt>
                    <dd class="mt-1 text-body text-primary-text">
                        @if ($region->parent !== null)
                            <a href="{{ route('admin.regions.show', $region->parent) }}" class="font-semibold text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-brand-700">
                                {{ $region->parent->name }}
                            </a>
                        @else
                            None (root region)
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Status</dt>
                    <dd class="mt-1"><x-ui.badge :status="$region->status" /></dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Listings using this region</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $region->listings_count }}</dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Created</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $region->created_at->format('j M Y, H:i') }}</dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Last updated</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $region->updated_at->format('j M Y, H:i') }}</dd>
                </div>
            </dl>
        </x-ui.card>

        @if ($region->parent_id === null)
            <x-ui.card>
                <x-slot:header>
                    <h2 class="text-heading-3 text-primary-text">Sub-regions</h2>
                </x-slot:header>

                @if ($region->children->isEmpty())
                    <p class="text-body-small text-secondary-text">No sub-regions yet.</p>
                @else
                    <ul class="divide-y divide-border">
                        @foreach ($region->children as $child)
                            <li class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                <div>
                                    <a href="{{ route('admin.regions.show', $child) }}" class="font-semibold text-primary-text hover:text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-brand-700">
                                        {{ $child->name }}
                                    </a>
                                    <p class="mt-0.5 text-caption text-muted-text">{{ $child->slug }}</p>
                                </div>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <x-ui.badge :status="$child->status" />
                                    @if ($child->status === 'active' && ! $child->isEffectivelyActive())
                                        <x-ui.badge variant="warning">Parent inactive</x-ui.badge>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>
        @endif
    </div>
@endsection