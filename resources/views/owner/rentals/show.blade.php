@extends('layouts.owner.app')

@section('title', $record->equipment_name_snapshot.' — RENT-ALL')

@section('content')
    @php
        $statusOptions = [
            'planned' => 'Planned',
            'ongoing' => 'Ongoing',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
        ];
    @endphp

    <div class="space-y-8">
        <header class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-heading-2 text-primary-text">{{ $record->equipment_name_snapshot }}</h1>
                    <x-ui.badge :status="$record->status" />
                </div>
                <p class="mt-1 text-body text-secondary-text">Added {{ $record->created_at->diffForHumans() }}</p>
            </div>
            <a href="{{ route('owner.rentals.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-md border border-border bg-surface px-4 py-2 text-body-small font-semibold text-primary-text hover:bg-background focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                Back to rental records
            </a>
        </header>

        @if ($record->listing_id === null)
            <div class="rounded-md border border-border bg-background px-4 py-3 text-body-small text-secondary-text" role="status">
                The original listing was permanently deleted. This historical record is preserved with the equipment name captured when the record was created.
            </div>
        @endif

        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('owner.rentals.edit', $record) }}" class="inline-flex min-h-10 items-center justify-center rounded-md border border-transparent bg-brand-700 px-4 py-2 text-body-small font-semibold text-white hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                Edit record
            </a>

            <form method="POST" action="{{ route('owner.rentals.status', $record) }}" class="flex flex-wrap items-center gap-2">
                @csrf
                @method('PATCH')
                <label for="status" class="sr-only">Rental status</label>
                <select
                    id="status"
                    name="status"
                    class="min-h-10 rounded-md border border-border bg-surface px-3 py-2 text-body-small text-primary-text focus:border-brand-700 focus:outline-none"
                >
                    @foreach ($statusOptions as $value => $label)
                        <option value="{{ $value }}" @selected($record->status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <x-ui.button type="submit" variant="secondary">Update status</x-ui.button>
                <x-forms.error :message="$errors->first('status')" />
            </form>

            <x-ui.modal title="Delete rental record" size="sm" destructive>
                <x-slot:trigger>
                    <span class="inline-flex min-h-10 items-center justify-center rounded-md border border-transparent bg-danger px-4 py-2 text-body-small font-semibold text-white hover:bg-danger/90">
                        Delete
                    </span>
                </x-slot:trigger>
                <p>This permanently deletes the rental record for {{ $record->equipment_name_snapshot }} rented by {{ $record->renter_name }}. This action cannot be undone.</p>
                <x-slot:footer>
                    <form method="POST" action="{{ route('owner.rentals.destroy', $record) }}">
                        @csrf
                        @method('DELETE')
                        <x-ui.button type="submit" variant="danger">Delete record</x-ui.button>
                    </form>
                </x-slot:footer>
            </x-ui.modal>
        </div>

        <x-ui.card>
            <x-slot:header>
                <h2 class="text-heading-3 text-primary-text">Rental details</h2>
            </x-slot:header>

            <dl class="grid gap-x-8 gap-y-5 sm:grid-cols-2">
                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Equipment name</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $record->equipment_name_snapshot }}</dd>
                </div>

                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Current listing</dt>
                    <dd class="mt-1 text-body text-primary-text">
                        @if ($record->listing)
                            <a href="{{ route('owner.listings.show', $record->listing) }}" class="font-semibold text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-brand-700">
                                {{ $record->listing->equipment_name }}
                            </a>
                        @else
                            <span class="text-muted-text">Listing deleted — history preserved</span>
                        @endif
                    </dd>
                </div>

                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Renter name</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $record->renter_name }}</dd>
                </div>

                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Renter WhatsApp</dt>
                    <dd class="mt-1 text-body text-primary-text">
                        @if ($record->renter_whatsapp)
                            {{ $record->renter_whatsapp }}
                        @else
                            <span class="text-muted-text">Not provided</span>
                        @endif
                    </dd>
                </div>

                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Start date</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $record->start_date->format('j M Y') }}</dd>
                </div>

                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">End date</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $record->end_date->format('j M Y') }}</dd>
                </div>

                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Status</dt>
                    <dd class="mt-1"><x-ui.badge :status="$record->status" /></dd>
                </div>

                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Created</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $record->created_at->format('j M Y, H:i') }}</dd>
                </div>

                <div>
                    <dt class="text-caption font-semibold uppercase text-muted-text">Last updated</dt>
                    <dd class="mt-1 text-body text-primary-text">{{ $record->updated_at->format('j M Y, H:i') }}</dd>
                </div>

                <div class="sm:col-span-2">
                    <dt class="text-caption font-semibold uppercase text-muted-text">Notes</dt>
                    <dd class="mt-1 whitespace-pre-line text-body text-primary-text">
                        @if ($record->notes)
                            {{ $record->notes }}
                        @else
                            <span class="text-muted-text">No notes</span>
                        @endif
                    </dd>
                </div>
            </dl>
        </x-ui.card>
    </div>
@endsection