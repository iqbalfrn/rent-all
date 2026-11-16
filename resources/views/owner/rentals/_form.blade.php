@php
    $statusOptions = [
        'planned' => 'Planned',
        'ongoing' => 'Ongoing',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];
    $isEdit = $record !== null;
@endphp

<form method="POST" action="{{ $action }}" class="space-y-6" novalidate>
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <x-ui.card>
        <x-slot:header>
            <h2 class="text-heading-3 text-primary-text">Equipment &amp; renter</h2>
        </x-slot:header>

        <div class="space-y-5">
            @if ($isEdit)
                <div class="rounded-md border border-border bg-background px-4 py-3">
                    <p class="text-caption font-semibold uppercase text-muted-text">Equipment</p>
                    <p class="mt-1 text-body font-semibold text-primary-text">{{ $record->equipment_name_snapshot }}</p>
                    @if ($record->listing)
                        <a href="{{ route('owner.listings.show', $record->listing) }}" class="mt-1 inline-block text-body-small font-semibold text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-brand-700">
                            View current listing
                        </a>
                    @else
                        <p class="mt-1 text-body-small text-muted-text">The original listing was deleted. The equipment name above is preserved from when this record was created.</p>
                    @endif
                    <p class="mt-2 text-body-small text-muted-text">The equipment and listing cannot be changed after a rental record is created.</p>
                </div>
            @else
                <x-forms.select
                    name="listing_id"
                    label="Listing"
                    :value="null"
                    :options="$listings"
                    placeholder="Select listing"
                    hint="Only your published, unavailable, or archived listings can be selected. The equipment name is captured automatically."
                    required
                />
            @endif

            <div class="grid gap-5 sm:grid-cols-2">
                <x-forms.input
                    name="renter_name"
                    label="Renter name"
                    :value="$record?->renter_name"
                    maxlength="100"
                    required
                />

                <x-forms.input
                    name="renter_whatsapp"
                    label="Renter WhatsApp (optional)"
                    :value="$record?->renter_whatsapp"
                    maxlength="30"
                    hint="e.g. 081234567890"
                />
            </div>
        </div>
    </x-ui.card>

    <x-ui.card>
        <x-slot:header>
            <h2 class="text-heading-3 text-primary-text">Rental period &amp; status</h2>
        </x-slot:header>

        <div class="space-y-5">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-forms.input
                    name="start_date"
                    label="Start date"
                    type="date"
                    :value="$record?->start_date?->format('Y-m-d')"
                    required
                />

                <x-forms.input
                    name="end_date"
                    label="End date"
                    type="date"
                    :value="$record?->end_date?->format('Y-m-d')"
                    hint="Must be on or after the start date."
                    required
                />
            </div>

            <x-forms.select
                name="status"
                label="Status"
                :value="$record?->status ?? 'planned'"
                :options="$statusOptions"
                placeholder="Select status"
                hint="Statuses are updated manually; they never change automatically based on dates."
                required
            />

            <x-forms.textarea
                name="notes"
                label="Notes (optional)"
                :value="$record?->notes"
                rows="4"
            />
        </div>
    </x-ui.card>

    <div class="flex flex-wrap items-center justify-end gap-3">
        <a href="{{ $isEdit ? route('owner.rentals.show', $record) : route('owner.rentals.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-md border border-border bg-surface px-4 py-2 text-body-small font-semibold text-primary-text hover:bg-background focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
            Cancel
        </a>
        <x-ui.button type="submit">{{ $submitLabel }}</x-ui.button>
    </div>
</form>