<?php

namespace App\Services\Admin;

use App\Models\RentalRecord;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class AdminRentalRecordService
{
    public const PER_PAGE = 10;

    public const STATUSES = ['planned', 'ongoing', 'completed', 'cancelled'];

    /**
     * @return LengthAwarePaginator<int, RentalRecord>
     */
    public function paginate(string $search = '', string $status = '', string $ownerId = ''): LengthAwarePaginator
    {
        return RentalRecord::query()
            ->with([
                'owner:id,username,full_name,name',
                'listing:id,equipment_name,status',
            ])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('equipment_name_snapshot', 'like', "%{$search}%")
                        ->orWhere('renter_name', 'like', "%{$search}%")
                        ->orWhere('renter_whatsapp', 'like', "%{$search}%")
                        ->orWhereHas('owner', function (Builder $owner) use ($search): void {
                            $owner->where('username', 'like', "%{$search}%")
                                ->orWhere('full_name', 'like', "%{$search}%")
                                ->orWhere('name', 'like', "%{$search}%");
                        });
                });
            })
            ->when(in_array($status, self::STATUSES, true), fn (Builder $query): Builder => $query->where('status', $status))
            ->when($ownerId !== '', fn (Builder $query): Builder => $query->where('owner_id', (int) $ownerId))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);
    }

    /**
     * @return array<int, string>
     */
    public function ownerOptions(): array
    {
        return User::query()
            ->where('role', 'owner')
            ->orderBy('full_name')
            ->orderBy('username')
            ->get(['id', 'username', 'full_name', 'name'])
            ->mapWithKeys(fn (User $owner): array => [
                $owner->id => ($owner->full_name ?? $owner->name).' (@'.$owner->username.')',
            ])
            ->all();
    }

    public function detail(RentalRecord $rentalRecord): RentalRecord
    {
        return $rentalRecord->load([
            'owner:id,username,full_name,name,status,created_at',
            'listing:id,category_id,region_id,equipment_name,status',
            'listing.category:id,name,parent_id',
            'listing.category.parent:id,name',
            'listing.region:id,name,parent_id',
            'listing.region.parent:id,name',
        ]);
    }
}
