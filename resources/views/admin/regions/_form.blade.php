@php
    $isEdit = $region !== null;
    $parentOptions = ['' => 'No parent (root region)'] + $parents;
@endphp

<form method="POST" action="{{ $action }}" class="space-y-6" novalidate>
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <x-ui.card>
        <x-slot:header>
            <h2 class="text-heading-3 text-primary-text">Region details</h2>
        </x-slot:header>

        <div class="space-y-5">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-forms.input
                    name="name"
                    label="Name"
                    :value="$region?->name"
                    maxlength="100"
                    required
                />

                <x-forms.input
                    name="slug"
                    label="Slug"
                    :value="$region?->slug"
                    maxlength="120"
                    hint="Lowercase letters, numbers, dashes, and underscores. Globally unique across all regions."
                    required
                />
            </div>

            <x-forms.select
                name="parent_id"
                label="Parent region"
                :value="$region?->parent_id"
                :options="$parentOptions"
                placeholder="Select parent region"
                hint="Two levels maximum. Regions with sub-regions or listings cannot be moved."
            />

            @if (! $isEdit)
                <x-forms.select
                    name="status"
                    label="Status"
                    value="active"
                    :options="['active' => 'Active', 'inactive' => 'Inactive']"
                    placeholder="Select status"
                    hint="Inactive regions cannot be selected for new or edited listings."
                    required
                />
            @else
                <p class="text-body-small text-muted-text">
                    Status is managed with the activate/deactivate actions on the region detail page.
                </p>
            @endif
        </div>
    </x-ui.card>

    <div class="flex flex-wrap items-center gap-3">
        <x-ui.button type="submit">{{ $isEdit ? 'Save changes' : 'Create region' }}</x-ui.button>
        <a href="{{ $isEdit ? route('admin.regions.show', $region) : route('admin.regions.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-md px-4 py-2 text-body-small font-semibold text-secondary-text hover:bg-background focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
            Cancel
        </a>
    </div>
</form>