@extends('layouts.admin.app')

@section('title', 'Listing details — RENT-ALL')

@section('content')
    @php
        $conditionLabels = ['good' => 'Good', 'minor_defect' => 'Minor defect', 'major_defect' => 'Major defect'];
        $categoryPath = $listing->category->parent !== null
            ? $listing->category->parent->name.' — '.$listing->category->name
            : $listing->category->name;
        $regionPath = $listing->region->parent !== null
            ? $listing->region->parent->name.' — '.$listing->region->name
            : $listing->region->name;
        $reasonCategories = config('listing_moderation.reason_categories');
        $canSuspend = in_array($listing->status, config('listing_moderation.suspendable_statuses'), true);
    @endphp

    <div class="space-y-8">
        <header class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-heading-2 text-primary-text">{{ $listing->equipment_name }}</h1>
                <p class="mt-1 text-body text-secondary-text">Listed by {{ $listing->owner->full_name ?? $listing->owner->name }} ({{ '@'.$listing->owner->username }})</p>
            </div>
            <x-ui.badge :status="$listing->status" />
        </header>

        <a href="{{ route('admin.listings.index') }}" class="inline-block text-body-small font-semibold text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-brand-700">
            &larr; Back to listings
        </a>

        @if ($listing->status === 'suspended')
            <div class="rounded-md border border-danger/30 bg-danger/10 px-4 py-3 text-body-small text-danger" role="alert">
                <p class="font-semibold">This listing is suspended.</p>
                <dl class="mt-2 space-y-1">
                    <div>
                        <dt class="inline font-semibold">Previous status:</dt>
                        <dd class="inline">{{ ucfirst((string) $listing->suspended_from_status) }}</dd>
                    </div>
                    <div>
                        <dt class="inline font-semibold">Reason category:</dt>
                        <dd class="inline">{{ $reasonCategories[$listing->suspend_reason_category] ?? $listing->suspend_reason_category }}</dd>
                    </div>
                    @if ($listing->suspend_reason_details)
                        <div>
                            <dt class="inline font-semibold">Reason details:</dt>
                            <dd class="inline whitespace-pre-line">{{ $listing->suspend_reason_details }}</dd>
                        </div>
                    @endif
                </dl>
            </div>
        @endif

        <x-ui.card>
            <x-slot:header>
                <h2 class="text-heading-3 text-primary-text">Moderation actions</h2>
            </x-slot:header>

            @if ($errors->any())
                <div class="mb-4 rounded-md border border-danger/30 bg-danger/10 px-4 py-3 text-body-small text-danger" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <div class="flex flex-wrap items-center gap-3">
                @if ($canSuspend)
                    <x-ui.modal title="Suspend listing" size="md" destructive>
                        <x-slot:trigger>
                            <span class="inline-flex min-h-10 items-center justify-center rounded-md border border-transparent bg-danger px-4 py-2 text-body-small font-semibold text-white hover:bg-danger/90">
                                Suspend
                            </span>
                        </x-slot:trigger>
                        <form method="POST" action="{{ route('admin.listings.suspend', $listing) }}" class="space-y-4">
                            @csrf
                            @method('PATCH')
                            <p>
                                Suspend <span class="font-semibold text-primary-text">{{ $listing->equipment_name }}</span>?
                                It will be hidden from the public catalog until restored. The current status
                                ({{ $listing->status }}) is stored so it can be restored later.
                            </p>
                            <x-forms.select
                                name="reason_category"
                                label="Reason category"
                                placeholder="Select a reason"
                                :options="$reasonCategories"
                                required
                            />
                            <x-forms.textarea
                                name="reason_details"
                                label="Reason details (optional)"
                                rows="3"
                                hint="Up to {{ config('listing_moderation.reason_details_max') }} characters."
                            />
                            <div class="flex justify-end gap-2">
                                <x-ui.button type="button" variant="secondary" x-on:click="close()">Cancel</x-ui.button>
                                <x-ui.button type="submit" variant="danger">Suspend listing</x-ui.button>
                            </div>
                        </form>
                    </x-ui.modal>
                @endif

                @if ($listing->status === 'suspended')
                    <x-ui.modal title="Restore listing" size="sm">
                        <x-slot:trigger>
                            <span class="inline-flex min-h-10 items-center justify-center rounded-md border border-transparent bg-brand-700 px-4 py-2 text-body-small font-semibold text-white hover:bg-brand-800">
                                Restore
                            </span>
                        </x-slot:trigger>
                        <form method="POST" action="{{ route('admin.listings.restore', $listing) }}" class="space-y-4">
                            @csrf
                            @method('PATCH')
                            <p>
                                Restore <span class="font-semibold text-primary-text">{{ $listing->equipment_name }}</span>
                                to its previous status ({{ ucfirst((string) $listing->suspended_from_status) }})?
                                Suspension metadata will be cleared.
                            </p>
                            <div class="flex justify-end gap-2">
                                <x-ui.button type="button" variant="secondary" x-on:click="close()">Cancel</x-ui.button>
                                <x-ui.button type="submit" variant="primary">Restore listing</x-ui.button>
                            </div>
                        </form>
                    </x-ui.modal>
                @endif

                <x-ui.modal title="Permanently delete listing" size="md" destructive>
                    <x-slot:trigger>
                        <span class="inline-flex min-h-10 items-center justify-center rounded-md border border-border bg-surface px-4 py-2 text-body-small font-semibold text-danger hover:bg-danger/10">
                            Delete permanently
                        </span>
                    </x-slot:trigger>
                    <form method="POST" action="{{ route('admin.listings.destroy', $listing) }}" class="space-y-4" x-data="{ confirmed: false }">
                        @csrf
                        @method('DELETE')
                        <p>
                            Permanently delete <span class="font-semibold text-primary-text">{{ $listing->equipment_name }}</span>
                            and all of its images? This cannot be undone. Historical rental records are preserved
                            and keep their equipment name snapshot.
                        </p>
                        <label class="flex items-start gap-2 text-body-small text-primary-text">
                            <input type="checkbox" x-model="confirmed" class="mt-1 h-4 w-4 rounded border-border text-brand-700 focus:ring-brand-700">
                            <span>I understand this permanently deletes the listing and its images.</span>
                        </label>
                        <div class="flex justify-end gap-2">
                            <x-ui.button type="button" variant="secondary" x-on:click="close()">Cancel</x-ui.button>
                            <x-ui.button type="submit" variant="danger" x-bind:disabled="! confirmed">Delete permanently</x-ui.button>
                        </div>
                    </form>
                </x-ui.modal>
            </div>
        </x-ui.card>

        <x-ui.card>
            <x-slot:header>
                <h2 class="text-heading-3 text-primary-text">Listing information</h2>
            </x-slot:header>

            <dl class="grid gap-x-8 gap-y-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <dt class="text-caption font-semibold uppercase text-muted-text">Description</dt>
                    <dd class="mt-1 whitespace-pre-line text-body text-primary-text">{{ $listing->description }}</dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Condition</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $conditionLabels[$listing->condition] ?? $listing->condition }}</dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Status</dt>
                    <dd class="mt-1"><x-ui.badge :status="$listing->status" /></dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Category</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $categoryPath }}</dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Region</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $regionPath }}</dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Area detail</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $listing->area_detail }}</dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Rental price</dt>
                    <dd class="mt-1 text-body text-primary-text">
                        @if ($listing->rental_price !== null)
                            Rp {{ number_format((float) $listing->rental_price, 0, ',', '.') }}/{{ $listing->rental_price_unit }}
                        @else
                            <span class="text-muted-text">Not listed</span>
                        @endif
                    </dd>
                </div>
                @if ($listing->rental_terms)
                    <div class="sm:col-span-2">
                        <dt class="text-caption font-semibold uppercase text-muted-text">Rental terms</dt>
                        <dd class="mt-1 whitespace-pre-line text-body text-primary-text">{{ $listing->rental_terms }}</dd>
                    </div>
                @endif
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Rental records</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $listing->rental_records_count }}</dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Created</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $listing->created_at->format('j M Y, H:i') }}</dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Last updated</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $listing->updated_at->format('j M Y, H:i') }}</dd>
                </div>
            </dl>
        </x-ui.card>

        <x-ui.card>
            <x-slot:header>
                <h2 class="text-heading-3 text-primary-text">Owner information</h2>
            </x-slot:header>

            <dl class="grid gap-x-8 gap-y-5 sm:grid-cols-2">
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Full name</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $listing->owner->full_name ?? $listing->owner->name }}</dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Username</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ '@'.$listing->owner->username }}</dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Account status</dt>
                    <dd class="mt-1"><x-ui.badge :status="$listing->owner->status" /></dd>
                </div>
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Member since</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $listing->owner->created_at->format('j M Y') }}</dd>
                </div>
            </dl>
        </x-ui.card>

        <x-ui.card>
            <x-slot:header>
                <h2 class="text-heading-3 text-primary-text">Photos</h2>
            </x-slot:header>

            @if ($listing->images->isEmpty())
                <p class="text-body-small text-secondary-text">This listing has no photos.</p>
            @else
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($listing->images as $image)
                        <img
                            src="{{ Storage::disk(config('filesystems.listing_images_disk'))->url($image->image_path) }}"
                            alt="Photo {{ $image->sort_order }} of {{ $listing->equipment_name }}"
                            class="aspect-square w-full rounded-lg border border-border object-cover"
                            loading="lazy"
                            width="400"
                            height="400"
                        >
                    @endforeach
                </div>
            @endif
        </x-ui.card>
    </div>
@endsection