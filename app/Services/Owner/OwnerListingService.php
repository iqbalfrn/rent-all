<?php

namespace App\Services\Owner;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Listing;
use App\Models\Region;
use App\Models\User;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class OwnerListingService
{
    private const MAX_PHOTOS = 5;

    private const DELETE_ATTEMPTS = 3;

    private const WEBP_QUALITY = 80;

    /**
     * @param  array<string, mixed>  $data
     * @param  list<UploadedFile>  $photos
     */
    public function create(User $owner, array $data, array $photos = []): Listing
    {
        $this->assertTaxonomyAvailable((int) $data['category_id'], (int) $data['region_id']);
        $this->assertPhotoCount($data['status'], count($photos), 0);

        $writtenPaths = [];

        try {
            return DB::transaction(function () use ($owner, $data, $photos, &$writtenPaths): Listing {
                $listing = $owner->listings()->create($this->attributes($data));

                foreach (array_values($photos) as $index => $photo) {
                    $stored = $this->storePhoto($photo);
                    $writtenPaths[] = $stored['image_path'];
                    $listing->images()->create($stored + ['sort_order' => $index + 1]);
                }

                $this->audit($owner, 'listing.created', $listing, null, $this->snapshot($listing));

                return $listing;
            });
        } catch (Throwable $e) {
            $this->deleteFiles($writtenPaths);

            throw $e;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<UploadedFile>  $photos
     */
    public function update(User $owner, Listing $listing, array $data, array $photos = []): Listing
    {
        $this->assertTaxonomyAvailable((int) $data['category_id'], (int) $data['region_id']);

        $listing->load('images');
        $existing = $listing->images->keyBy('id');

        $removeIds = array_map('intval', $data['remove_photos'] ?? []);

        foreach ($removeIds as $id) {
            if (! $existing->has($id)) {
                throw ValidationException::withMessages([
                    'remove_photos' => 'One or more selected photos do not belong to this listing.',
                ]);
            }
        }

        $remaining = $existing->except($removeIds)->values()->all();
        $this->assertPhotoCount($data['status'], count($photos), count($remaining));

        $positions = $data['photo_positions'] ?? [];
        usort($remaining, function ($a, $b) use ($positions): int {
            return [
                (int) ($positions[$a->id] ?? $a->sort_order),
                $a->sort_order,
            ] <=> [
                (int) ($positions[$b->id] ?? $b->sort_order),
                $b->sort_order,
            ];
        });

        $old = $this->snapshot($listing);
        $removedPaths = $existing->only($removeIds)->pluck('image_path')->all();
        $writtenPaths = [];

        try {
            $updated = DB::transaction(function () use ($owner, $listing, $data, $photos, $remaining, $removeIds, $old, &$writtenPaths): Listing {
                $listing->fill($this->attributes($data))->save();

                if ($removeIds !== []) {
                    $listing->images()->whereIn('id', $removeIds)->delete();
                }

                $desiredOrder = array_map(fn ($image): int => $image->id, $remaining);
                $currentOrder = $listing->images()->orderBy('sort_order')->pluck('id')->all();

                // Rebuild rows so UNIQUE(listing_id, sort_order) never collides mid-permutation.
                if ($currentOrder !== $desiredOrder) {
                    $rows = $listing->images()->whereIn('id', $desiredOrder)->get()->keyBy('id');
                    $listing->images()->whereIn('id', $desiredOrder)->delete();

                    foreach ($desiredOrder as $index => $id) {
                        $row = $rows[$id];
                        $listing->images()->create([
                            'image_path' => $row->image_path,
                            'mime_type' => $row->mime_type,
                            'file_size' => $row->file_size,
                            'sort_order' => $index + 1,
                        ]);
                    }
                }

                foreach (array_values($photos) as $index => $photo) {
                    $stored = $this->storePhoto($photo);
                    $writtenPaths[] = $stored['image_path'];
                    $listing->images()->create($stored + ['sort_order' => count($desiredOrder) + $index + 1]);
                }

                $listing->load('images');
                $new = $this->snapshot($listing);

                if ($old !== $new) {
                    $this->audit(
                        $owner,
                        'listing.updated',
                        $listing,
                        $this->changed($new, $old),
                        $this->changed($old, $new),
                    );
                }

                return $listing;
            });
        } catch (Throwable $e) {
            $this->deleteFiles($writtenPaths);

            throw $e;
        }

        $this->deleteFiles($removedPaths);

        return $updated;
    }

    public function updateAvailability(User $owner, Listing $listing, string $status): Listing
    {
        if ($listing->status === $status) {
            return $listing;
        }

        if ($status === 'published') {
            $this->assertTaxonomyAvailable($listing->category_id, $listing->region_id);
            $this->assertPhotoCount('published', 0, $listing->images()->count());
        }

        return DB::transaction(function () use ($owner, $listing, $status): Listing {
            $previous = $listing->status;
            $listing->status = $status;
            $listing->save();

            $this->audit(
                $owner,
                'listing.availability_updated',
                $listing,
                ['status' => $previous],
                ['status' => $status],
            );

            return $listing;
        });
    }

    public function archive(User $owner, Listing $listing): Listing
    {
        return DB::transaction(function () use ($owner, $listing): Listing {
            $previous = $listing->status;
            $listing->status = 'archived';
            $listing->save();

            $this->audit(
                $owner,
                'listing.archived',
                $listing,
                ['status' => $previous],
                ['status' => 'archived'],
            );

            return $listing;
        });
    }

    public function delete(User $owner, Listing $listing): void
    {
        $paths = $listing->images()->pluck('image_path')->all();
        $old = $this->snapshot($listing);

        DB::transaction(function () use ($owner, $listing, $old): void {
            $this->audit($owner, 'listing.deleted', $listing, $old, null);
            $listing->delete();
        });

        $this->deleteFiles($paths);
    }

    /**
     * @return array{categories: array<int, string>, regions: array<int, string>}
     */
    public function formOptions(): array
    {
        $categories = Category::query()
            ->with('parent')
            ->where('status', 'active')
            ->whereDoesntHave('children')
            ->get()
            ->filter(fn (Category $category): bool => $category->isEffectivelyActive())
            ->sortBy('name')
            ->mapWithKeys(fn (Category $category): array => [
                $category->id => $category->parent !== null
                    ? $category->parent->name.' — '.$category->name
                    : $category->name,
            ])
            ->all();

        $regions = Region::query()
            ->with('parent')
            ->where('status', 'active')
            ->get()
            ->filter(fn (Region $region): bool => $region->isEffectivelyActive())
            ->sortBy('name')
            ->mapWithKeys(fn (Region $region): array => [
                $region->id => $region->parent !== null
                    ? $region->parent->name.' — '.$region->name
                    : $region->name,
            ])
            ->all();

        return ['categories' => $categories, 'regions' => $regions];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        return [
            'category_id' => (int) $data['category_id'],
            'region_id' => (int) $data['region_id'],
            'equipment_name' => $data['equipment_name'],
            'description' => $data['description'],
            'condition' => $data['condition'],
            'rental_price' => $data['rental_price'] ?? null,
            'rental_price_unit' => $data['rental_price_unit'] ?? null,
            'rental_terms' => $data['rental_terms'] ?? null,
            'area_detail' => $data['area_detail'],
            'status' => $data['status'],
        ];
    }

    private function assertTaxonomyAvailable(int $categoryId, int $regionId): void
    {
        $category = Category::with('parent')->find($categoryId);

        if (
            $category === null
            || ! $category->isEffectivelyActive()
            || $category->children()->exists()
        ) {
            throw ValidationException::withMessages([
                'category_id' => 'The selected category is not available for listings.',
            ]);
        }

        $region = Region::with('parent')->find($regionId);

        if (
            $region === null
            || ! $region->isEffectivelyActive()
        ) {
            throw ValidationException::withMessages([
                'region_id' => 'The selected region is not available for listings.',
            ]);
        }
    }

    private function assertPhotoCount(string $status, int $newCount, int $remainingCount): void
    {
        $total = $newCount + $remainingCount;

        if ($total > self::MAX_PHOTOS) {
            throw ValidationException::withMessages([
                'photos' => 'A listing may have at most 5 photos.',
            ]);
        }

        if ($status === 'published' && $total < 1) {
            throw ValidationException::withMessages([
                'photos' => 'At least one photo is required to publish a listing.',
            ]);
        }
    }

    /**
     * @return array{image_path: string, mime_type: string, file_size: int}
     */
    private function storePhoto(UploadedFile $photo): array
    {
        $contents = file_get_contents($photo->getRealPath());
        $webp = $this->toWebp($contents);

        if ($webp !== null) {
            $path = 'listings/'.Str::uuid().'.webp';
            $this->disk()->put($path, $webp);

            return ['image_path' => $path, 'mime_type' => 'image/webp', 'file_size' => strlen($webp)];
        }

        $path = 'listings/'.Str::uuid().'.'.$photo->extension();
        $this->disk()->put($path, $contents);

        return [
            'image_path' => $path,
            'mime_type' => (string) $photo->getMimeType(),
            'file_size' => strlen($contents),
        ];
    }

    private function toWebp(string $contents): ?string
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagewebp')) {
            return null;
        }

        $image = @imagecreatefromstring($contents);

        if ($image === false) {
            return null;
        }

        imagepalettetotruecolor($image);
        imagealphablending($image, false);
        imagesavealpha($image, true);

        ob_start();
        $ok = imagewebp($image, null, self::WEBP_QUALITY);
        $data = ob_get_clean();
        imagedestroy($image);

        return $ok && is_string($data) && $data !== '' ? $data : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(Listing $listing): array
    {
        $listing->loadMissing('images');

        return [
            'equipment_name' => $listing->equipment_name,
            'description' => $listing->description,
            'condition' => $listing->condition,
            'category_id' => $listing->category_id,
            'region_id' => $listing->region_id,
            'rental_price' => $listing->rental_price,
            'rental_price_unit' => $listing->rental_price_unit,
            'rental_terms' => $listing->rental_terms,
            'area_detail' => $listing->area_detail,
            'status' => $listing->status,
            'photos' => $listing->images
                ->sortBy('sort_order')
                ->map(fn ($image): array => [
                    'image_path' => $image->image_path,
                    'sort_order' => $image->sort_order,
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $from
     * @param  array<string, mixed>  $to
     * @return array<string, mixed>
     */
    private function changed(array $from, array $to): array
    {
        $diff = [];

        foreach ($to as $key => $value) {
            if (! array_key_exists($key, $from) || $from[$key] !== $value) {
                $diff[$key] = $value;
            }
        }

        return $diff;
    }

    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    private function audit(User $actor, string $action, Listing $listing, ?array $old, ?array $new): void
    {
        AuditLog::create([
            'actor_id' => $actor->id,
            'actor_username' => (string) ($actor->username ?? ''),
            'actor_role' => $actor->role,
            'action' => $action,
            'target_type' => Listing::class,
            'target_id' => $listing->id,
            'old_values' => $old,
            'new_values' => $new,
        ]);
    }

    /**
     * @param  list<string>  $paths
     */
    private function deleteFiles(array $paths): void
    {
        foreach ($paths as $path) {
            for ($attempt = 1; $attempt <= self::DELETE_ATTEMPTS; $attempt++) {
                if (! $this->disk()->has($path) || $this->disk()->delete($path)) {
                    continue 2;
                }
            }

            Log::warning('Listing image cleanup failed after retries.', ['path' => $path]);
        }
    }

    private function disk(): Filesystem
    {
        return Storage::disk(config('filesystems.listing_images_disk'));
    }
}
