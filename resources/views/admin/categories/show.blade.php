@extends('layouts.admin.app')

@section('title', 'Category details — RENT-ALL')

@section('content')
    <div class="space-y-8">
        <header class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-heading-2 text-primary-text">{{ $category->name }}</h1>
                <p class="mt-1 text-body text-secondary-text">{{ $category->slug }}</p>
            </div>
            <div class="flex shrink-0 flex-wrap items-center gap-1.5">
                <x-ui.badge :status="$category->status" />
                @if ($category->status === 'active' && ! $category->isEffectivelyActive())
                    <x-ui.badge variant="warning">Parent inactive</x-ui.badge>
                @endif
            </div>
        </header>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('admin.categories.index') }}" class="inline-block text-body-small font-semibold text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-brand-700">
                &larr; Back to categories
            </a>
            <a href="{{ route('admin.categories.edit', $category) }}" class="inline-flex min-h-10 items-center justify-center rounded-md border border-border bg-surface px-4 py-2 text-body-small font-semibold text-primary-text hover:bg-background focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                Edit category
            </a>
        </div>

        @if (! $category->isEffectivelyActive())
            <div class="rounded-md border border-warning/30 bg-warning/10 px-4 py-3 text-body-small text-warning" role="alert">
                @if ($category->status === 'inactive')
                    This category is inactive and cannot be selected for new or edited listings.
                @else
                    This category is individually active, but its parent is inactive, so it is effectively unavailable for listings.
                @endif
                Existing listings keep their category reference.
            </div>
        @endif

        <x-ui.card>
            <x-slot:header>
                <h2 class="text-heading-3 text-primary-text">Category actions</h2>
            </x-slot:header>

            @if ($errors->any())
                <div class="mb-4 rounded-md border border-danger/30 bg-danger/10 px-4 py-3 text-body-small text-danger" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            @if ($category->status === 'active')
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <p class="max-w-prose text-body-small text-secondary-text">
                        Deactivation hides this category from owner listing forms.
                        @if ($category->children->isNotEmpty())
                            Its subcategories become effectively unavailable too, even if they stay individually active.
                        @endif
                        Existing listings and rental history are preserved.
                    </p>
                    <x-ui.modal title="Deactivate category" size="sm" destructive>
                        <x-slot:trigger>
                            <span class="inline-flex min-h-10 items-center justify-center rounded-md border border-transparent bg-danger px-4 py-2 text-body-small font-semibold text-white hover:bg-danger/90">
                                Deactivate
                            </span>
                        </x-slot:trigger>
                        <form method="POST" action="{{ route('admin.categories.deactivate', $category) }}" class="space-y-4">
                            @csrf
                            @method('PATCH')
                            <p>
                                Deactivate <span class="font-semibold text-primary-text">{{ $category->name }}</span>?
                                It will no longer be selectable for new or edited listings. Existing listings keep this category.
                            </p>
                            <div class="flex justify-end gap-2">
                                <x-ui.button type="button" variant="secondary" x-on:click="close()">Cancel</x-ui.button>
                                <x-ui.button type="submit" variant="danger">Deactivate category</x-ui.button>
                            </div>
                        </form>
                    </x-ui.modal>
                </div>
            @else
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <p class="max-w-prose text-body-small text-secondary-text">
                        This category is inactive. Reactivation makes it selectable again
                        @if ($category->parent !== null)
                            once its parent is also active
                        @endif
                        . Existing listings are not modified.
                    </p>
                    <x-ui.modal title="Activate category" size="sm">
                        <x-slot:trigger>
                            <span class="inline-flex min-h-10 items-center justify-center rounded-md border border-transparent bg-brand-700 px-4 py-2 text-body-small font-semibold text-white hover:bg-brand-800">
                                Activate
                            </span>
                        </x-slot:trigger>
                        <form method="POST" action="{{ route('admin.categories.activate', $category) }}" class="space-y-4">
                            @csrf
                            @method('PATCH')
                            <p>
                                Activate <span class="font-semibold text-primary-text">{{ $category->name }}</span>?
                                It becomes selectable for listings again.
                            </p>
                            <div class="flex justify-end gap-2">
                                <x-ui.button type="button" variant="secondary" x-on:click="close()">Cancel</x-ui.button>
                                <x-ui.button type="submit" variant="primary">Activate category</x-ui.button>
                            </div>
                        </form>
                    </x-ui.modal>
                </div>
            @endif
        </x-ui.card>

        <x-ui.card>
            <x-slot:header>
                <h2 class="text-heading-3 text-primary-text">Category information</h2>
            </x-slot:header>

            <dl class="grid gap-x-8 gap-y-5 sm:grid-cols-2">
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Name</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $category->name }}</dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Slug</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $category->slug }}</dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Parent category</dt>
                    <dd class="mt-1 text-body text-primary-text">
                        @if ($category->parent !== null)
                            <a href="{{ route('admin.categories.show', $category->parent) }}" class="font-semibold text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-brand-700">
                                {{ $category->parent->name }}
                            </a>
                        @else
                            None (root category)
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Icon</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $category->icon }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-caption font-semibold uppercase text-muted-text">Description</dt>
                    <dd class="mt-1 whitespace-pre-line text-body text-primary-text">{{ $category->description }}</dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Status</dt>
                    <dd class="mt-1"><x-ui.badge :status="$category->status" /></dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Listings using this category</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $category->listings_count }}</dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Created</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $category->created_at->format('j M Y, H:i') }}</dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Last updated</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $category->updated_at->format('j M Y, H:i') }}</dd>
                </div>
            </dl>
        </x-ui.card>

        @if ($category->parent_id === null)
            <x-ui.card>
                <x-slot:header>
                    <h2 class="text-heading-3 text-primary-text">Subcategories</h2>
                </x-slot:header>

                @if ($category->children->isEmpty())
                    <p class="text-body-small text-secondary-text">No subcategories yet.</p>
                @else
                    <ul class="divide-y divide-border">
                        @foreach ($category->children as $child)
                            <li class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                <div>
                                    <a href="{{ route('admin.categories.show', $child) }}" class="font-semibold text-primary-text hover:text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-brand-700">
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