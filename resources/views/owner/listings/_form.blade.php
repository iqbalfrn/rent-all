@php
    $conditionOptions = [
        'good' => 'Good',
        'minor_defect' => 'Minor defect',
        'major_defect' => 'Major defect',
    ];
    $statusOptions = [
        'published' => 'Published',
        'unavailable' => 'Unavailable',
    ];
    $isEdit = $listing !== null;
    $priceValue = $listing?->rental_price;
    if ($priceValue !== null && str_contains($priceValue, '.')) {
        $priceValue = rtrim(rtrim($priceValue, '0'), '.');
    }
    $photoErrors = array_merge([$errors->first('photos')], $errors->get('photos.*'));
    $photoErrors = array_filter($photoErrors);
@endphp

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-6" novalidate>
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <x-ui.card>
        <x-slot:header>
            <h2 class="text-heading-3 text-primary-text">Equipment details</h2>
        </x-slot:header>

        <div class="space-y-5">
            <x-forms.input
                name="equipment_name"
                label="Equipment name"
                :value="$listing?->equipment_name"
                maxlength="150"
                required
            />

            <x-forms.textarea
                name="description"
                label="Description"
                :value="$listing?->description"
                rows="5"
                required
            />

            <div class="grid gap-5 sm:grid-cols-2">
                <x-forms.select
                    name="condition"
                    label="Condition"
                    :value="$listing?->condition"
                    :options="$conditionOptions"
                    placeholder="Select condition"
                    required
                />

                <x-forms.select
                    name="status"
                    label="Status"
                    :value="$listing?->status ?? 'unavailable'"
                    :options="$statusOptions"
                    placeholder="Select status"
                    hint="Published listings need at least one photo and an active category and region."
                    required
                />
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <x-forms.select
                    name="category_id"
                    label="Category"
                    :value="$listing?->category_id"
                    :options="$categories"
                    placeholder="Select category"
                    required
                />

                <x-forms.select
                    name="region_id"
                    label="Region"
                    :value="$listing?->region_id"
                    :options="$regions"
                    placeholder="Select region"
                    required
                />
            </div>

            <x-forms.input
                name="area_detail"
                label="Area detail"
                :value="$listing?->area_detail"
                maxlength="150"
                hint="Pickup area or meeting point, e.g. street or neighbourhood."
                required
            />
        </div>
    </x-ui.card>

    <x-ui.card>
        <x-slot:header>
            <h2 class="text-heading-3 text-primary-text">Pricing &amp; terms</h2>
        </x-slot:header>

        <div class="space-y-5">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-forms.input
                    name="rental_price"
                    label="Rental price (Rp)"
                    type="number"
                    step="1"
                    min="0"
                    :value="$priceValue"
                    hint="Required. Whole rupiah amount without decimals, e.g. 150000."
                    required
                />

                <x-forms.input
                    name="rental_price_unit"
                    label="Price unit"
                    :value="$listing?->rental_price_unit"
                    maxlength="20"
                    hint="Required, e.g. day, week, month."
                    required
                />
            </div>

            <x-forms.textarea
                name="rental_terms"
                label="Rental terms (optional)"
                :value="$listing?->rental_terms"
                rows="3"
            />
        </div>
    </x-ui.card>

    <x-ui.card>
        <x-slot:header>
            <h2 class="text-heading-3 text-primary-text">Photos</h2>
        </x-slot:header>

        <div class="space-y-5">
            @if ($isEdit && $listing->images->isNotEmpty())
                <fieldset>
                    <legend class="text-body-small font-semibold text-primary-text">Current photos</legend>
                    <p class="mt-1 text-body-small text-muted-text">Set a position (1–5) to reorder, or tick remove to delete a photo.</p>

                    <ul class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($listing->images as $image)
                            <li class="rounded-md border border-border p-3">
                                <img
                                    src="{{ Storage::disk(config('filesystems.listing_images_disk'))->url($image->image_path) }}"
                                    alt="Photo {{ $image->sort_order }} of {{ $listing->equipment_name }}"
                                    class="aspect-square w-full rounded-sm object-cover"
                                    loading="lazy"
                                    width="200"
                                    height="200"
                                >
                                <div class="mt-3 flex items-center justify-between gap-2">
                                    <label class="flex items-center gap-2 text-body-small text-secondary-text">
                                        <span>Position</span>
                                        <input
                                            type="number"
                                            name="photo_positions[{{ $image->id }}]"
                                            value="{{ old('photo_positions.'.$image->id, $image->sort_order) }}"
                                            min="1"
                                            max="5"
                                            class="w-16 rounded-md border border-border bg-surface px-2 py-1 text-body-small text-primary-text focus:border-brand-700 focus:outline-none"
                                            aria-label="Position for photo {{ $image->sort_order }}"
                                        >
                                    </label>
                                    <label class="flex items-center gap-2 text-body-small text-danger">
                                        <input
                                            type="checkbox"
                                            name="remove_photos[]"
                                            value="{{ $image->id }}"
                                            class="rounded border-border text-danger focus:ring-danger"
                                            @checked(in_array($image->id, old('remove_photos', [])))
                                        >
                                        <span>Remove</span>
                                    </label>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                    <x-forms.error :message="$errors->first('remove_photos')" id="remove_photos-error" />
                </fieldset>
            @endif

            <div>
                <label for="photos" class="block text-body-small font-semibold text-primary-text">
                    {{ $isEdit ? 'Add more photos' : 'Upload photos' }}
                </label>
                <input
                    type="file"
                    id="photos"
                    name="photos[]"
                    multiple
                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                    class="mt-1 block w-full rounded-md border border-border bg-surface px-3 py-2 text-body-small text-primary-text file:mr-3 file:rounded-sm file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-body-small file:font-semibold file:text-brand-800 focus:border-brand-700 focus:outline-none"
                    aria-describedby="photos-hint photos-error"
                >
                <p id="photos-hint" class="mt-1 text-body-small text-muted-text">
                    Up to 5 photos total. JPG, PNG, or WebP, max 5MB each. A published listing needs at least one photo.
                </p>
                @foreach ($photoErrors as $message)
                    <x-forms.error :message="$message" />
                @endforeach
            </div>
        </div>
    </x-ui.card>

    <div class="flex flex-wrap items-center justify-end gap-3">
        <a href="{{ $isEdit ? route('owner.listings.show', $listing) : route('owner.listings.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-md border border-border bg-surface px-4 py-2 text-body-small font-semibold text-primary-text hover:bg-background focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
            Cancel
        </a>
        <x-ui.button type="submit">{{ $submitLabel }}</x-ui.button>
    </div>
</form>