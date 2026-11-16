<?php

namespace App\Services\Owner;

use App\Models\Listing;
use App\Models\RentalRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class OwnerDashboardService
{
    private const LISTING_STATUSES = ['published', 'unavailable', 'archived', 'suspended'];

    private const RENTAL_STATUSES = ['planned', 'ongoing', 'completed', 'cancelled'];

    private const RECENT_LIMIT = 5;

    /**
     * @return array{
     *     listingCounts: array<string, int>,
     *     rentalCounts: array<string, int>,
     *     recentListings: Collection<int, Listing>,
     *     recentRentals: Collection<int, RentalRecord>
     * }
     */
    public function overview(User $owner): array
    {
        return [
            'listingCounts' => $this->listingCounts($owner),
            'rentalCounts' => $this->rentalCounts($owner),
            'recentListings' => $this->recentListings($owner),
            'recentRentals' => $this->recentRentals($owner),
        ];
    }

    /**
     * @return array<string, int>
     */
    private function listingCounts(User $owner): array
    {
        $counts = Listing::query()
            ->where('owner_id', $owner->id)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();

        return $this->zeroFilled(self::LISTING_STATUSES, $counts);
    }

    /**
     * @return array<string, int>
     */
    private function rentalCounts(User $owner): array
    {
        $counts = RentalRecord::query()
            ->where('owner_id', $owner->id)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();

        return $this->zeroFilled(self::RENTAL_STATUSES, $counts);
    }

    /**
     * @return Collection<int, Listing>
     */
    private function recentListings(User $owner): Collection
    {
        return Listing::query()
            ->where('owner_id', $owner->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::RECENT_LIMIT)
            ->get([
                'id',
                'equipment_name',
                'status',
                'rental_price',
                'rental_price_unit',
                'created_at',
            ]);
    }

    /**
     * @return Collection<int, RentalRecord>
     */
    private function recentRentals(User $owner): Collection
    {
        return RentalRecord::query()
            ->where('owner_id', $owner->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::RECENT_LIMIT)
            ->get([
                'id',
                'equipment_name_snapshot',
                'renter_name',
                'start_date',
                'end_date',
                'status',
            ]);
    }

    /**
     * @param  list<string>  $statuses
     * @param  array<string, int|string>  $counts
     * @return array<string, int>
     */
    private function zeroFilled(array $statuses, array $counts): array
    {
        $filled = [];

        foreach ($statuses as $status) {
            $filled[$status] = (int) ($counts[$status] ?? 0);
        }

        return $filled;
    }
}
