@php
    $isEdit = $category !== null;
    $iconOptions = collect(config('taxonomy.icons'))->mapWithKeys(fn (string $icon): array => [$icon => $icon])->all();
    $parentOptions = ['' => 'No parent (root category)'] + $parents;
@endphp

<form method="POST" action="{{ $action }}" class="space-y-6" novalidate>
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <x-ui.card>
        <x-slot:header>
            <h2 class="text-heading-3 text-primary-text">Category details</h2>
        </x-slot:header>

        <div class="space-y-5">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-forms.input
                    name="name"
                    label="Name"
                    :value="$category?->name"
                    maxlength="100"
                    required
                />

                <x-forms.input
                    name="slug"
                    label="Slug"
                    :value="$category?->slug"
                    maxlength="120"
                    hint="Lowercase letters, numbers, dashes, and underscores. Must be unique."
                    required
                />
            </div>

            <x-forms.textarea
                name="description"
                label="Description"
                :value="$category?->description"
                rows="4"
                required
            />

            <div class="grid gap-5 sm:grid-cols-2">
                <x-forms.select
                    name="parent_id"
                    label="Parent category"
                    :value="$category?->parent_id"
                    :options="$parentOptions"
                    placeholder="Select parent category"
                    hint="Two levels maximum. Categories with subcategories or listings cannot be moved."
                />

                <x-forms.select
                    name="icon"
                    label="Icon"
                    :value="$category?->icon"
                    :options="$iconOptions"
                    placeholder="Select icon"
                    hint="Supported Lucide icon identifiers."
                    required
                />
            </div>

            @if (! $isEdit)
                <x-forms.select
                    name="status"
                    label="Status"
                    value="active"
                    :options="['active' => 'Active', 'inactive' => 'Inactive']"
                    placeholder="Select status"
                    hint="Inactive categories cannot be selected for new or edited listings."
                    required
                />
            @else
                <p class="text-body-small text-muted-text">
                    Status is managed with the activate/deactivate actions on the category detail page.
                </p>
            @endif
        </div>
    </x-ui.card>

    <div class="flex flex-wrap items-center gap-3">
        <x-ui.button type="submit">{{ $isEdit ? 'Save changes' : 'Create category' }}</x-ui.button>
        <a href="{{ $isEdit ? route('admin.categories.show', $category) : route('admin.categories.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-md px-4 py-2 text-body-small font-semibold text-secondary-text hover:bg-background focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
            Cancel
        </a>
    </div>
</form>