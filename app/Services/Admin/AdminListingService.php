<?php

namespace App\Services\Admin;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Listing;
use App\Models\Region;
use App\Models\User;
use App\Services\Owner\OwnerListingService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminListingService
{
    public const PER_PAGE = 10;

    public const STATUSES = ['published', 'unavailable', 'archived', 'suspended'];

    public function __construct(private readonly OwnerListingService $ownerListings) {}

    /**
     * @return LengthAwarePaginator<int, Listing>
     */
    public function paginate(string $search = '', string $status = '', string $categoryId = '', string $regionId = ''): LengthAwarePaginator
    {
        return Listing::query()
            ->with([
                'owner:id,username,full_name,name',
                'category:id,name',
                'region:id,name',
                'images:id,listing_id,image_path,sort_order',
            ])
            ->withCount('rentalRecords')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('equipment_name', 'like', "%{$search}%")
                        ->orWhereHas('owner', function ($owner) use ($search): void {
                            $owner->where('username', 'like', "%{$search}%")
                                ->orWhere('full_name', 'like', "%{$search}%")
                                ->orWhere('name', 'like', "%{$search}%");
                        });
                });
            })
            ->when(in_array($status, self::STATUSES, true), fn ($query) => $query->where('status', $status))
            ->when($categoryId !== '', fn ($query) => $query->where('category_id', (int) $categoryId))
            ->when($regionId !== '', fn ($query) => $query->where('region_id', (int) $regionId))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);
    }

    /**
     * @return array{categories: array<int, string>, regions: array<int, string>}
     */
    public function filterOptions(): array
    {
        return [
            'categories' => Category::query()->orderBy('name')->pluck('name', 'id')->all(),
            'regions' => Region::query()->orderBy('name')->pluck('name', 'id')->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function suspend(User $admin, Listing $listing, array $data): void
    {
        if (! in_array($listing->status, config('listing_moderation.suspendable_statuses'), true)) {
            throw ValidationException::withMessages([
                'status' => 'Only published or unavailable listings can be suspended.',
            ]);
        }

        if (! array_key_exists($data['reason_category'], config('listing_moderation.reason_categories'))) {
            throw ValidationException::withMessages([
                'reason_category' => 'The selected suspension reason category is not supported.',
            ]);
        }

        DB::transaction(function () use ($admin, $listing, $data): void {
            $old = $this->moderationSnapshot($listing);

            $listing->suspended_from_status = $listing->status;
            $listing->status = 'suspended';
            $listing->suspend_reason_category = $data['reason_category'];
            $listing->suspend_reason_details = $data['reason_details'] ?? null;
            $listing->save();

            $new = $this->moderationSnapshot($listing);

            $this->audit(
                $admin,
                'listing.suspended',
                $listing,
                $this->changed($new, $old),
                $this->changed($old, $new),
            );
        });
    }

    public function restore(User $admin, Listing $listing): void
    {
        if ($listing->status !== 'suspended') {
            throw ValidationException::withMessages([
                'status' => 'Only suspended listings can be restored.',
            ]);
        }

        $previous = $listing->suspended_from_status;

        if (! in_array($previous, config('listing_moderation.suspendable_statuses'), true)) {
            throw ValidationException::withMessages([
                'suspended_from_status' => 'The stored previous status is invalid, so this listing cannot be restored.',
            ]);
        }

        DB::transaction(function () use ($admin, $listing, $previous): void {
            $old = $this->moderationSnapshot($listing);

            $listing->status = $previous;
            $listing->suspended_from_status = null;
            $listing->suspend_reason_category = null;
            $listing->suspend_reason_details = null;
            $listing->save();

            $new = $this->moderationSnapshot($listing);

            $this->audit(
                $admin,
                'listing.restored',
                $listing,
                $this->changed($new, $old),
                $this->changed($old, $new),
            );
        });
    }

    /**
     * Permanently delete a listing, reusing the owner deletion operation so
     * image cleanup, the deletion snapshot audit, and rental-record preservation
     * follow the exact same conventions. The actor is the authenticated admin.
     */
    public function delete(User $admin, Listing $listing): void
    {
        $this->ownerListings->delete($admin, $listing);
    }

    /**
     * @return array<string, mixed>
     */
    private function moderationSnapshot(Listing $listing): array
    {
        return [
            'status' => $listing->status,
            'suspended_from_status' => $listing->suspended_from_status,
            'suspend_reason_category' => $listing->suspend_reason_category,
            'suspend_reason_details' => $listing->suspend_reason_details,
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
}
