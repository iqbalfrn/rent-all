<?php

namespace App\Services\Admin;

use App\Models\AuditLog;
use App\Models\Listing;
use App\Models\RentalRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class AdminDashboardService
{
    private const LISTING_STATUSES = ['published', 'unavailable', 'archived', 'suspended'];

    private const RECENT_LIMIT = 8;

    /**
     * @return array{
     *     totalOwners: int,
     *     activeOwners: int,
     *     inactiveOwners: int,
     *     totalListings: int,
     *     listingCounts: array<string, int>,
     *     totalRentals: int,
     *     recentActivities: Collection<int, AuditLog>
     * }
     */
    public function overview(): array
    {
        $ownerCounts = User::query()
            ->where('role', 'owner')
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $listingCounts = Listing::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return [
            'totalOwners' => (int) $ownerCounts->sum(),
            'activeOwners' => (int) ($ownerCounts['active'] ?? 0),
            'inactiveOwners' => (int) ($ownerCounts['inactive'] ?? 0),
            'totalListings' => (int) $listingCounts->sum(),
            'listingCounts' => $this->zeroFilled(self::LISTING_STATUSES, $listingCounts->all()),
            'totalRentals' => RentalRecord::query()->count(),
            'recentActivities' => $this->recentActivities(),
        ];
    }

    /**
     * @return Collection<int, AuditLog>
     */
    private function recentActivities(): Collection
    {
        return AuditLog::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::RECENT_LIMIT)
            ->get([
                'id',
                'actor_username',
                'actor_role',
                'action',
                'target_type',
                'target_id',
                'created_at',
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
