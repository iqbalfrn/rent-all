<?php

namespace App\Services\Owner;

use App\Models\AuditLog;
use App\Models\Listing;
use App\Models\RentalRecord;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OwnerRentalRecordService
{
    private const STATUSES = ['planned', 'ongoing', 'completed', 'cancelled'];

    private const SELECTABLE_LISTING_STATUSES = ['published', 'unavailable', 'archived'];

    private const PER_PAGE = 10;

    public function paginate(User $owner, string $search = '', string $status = ''): LengthAwarePaginator
    {
        return $owner->rentalRecords()
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('equipment_name_snapshot', 'like', "%{$search}%")
                        ->orWhere('renter_name', 'like', "%{$search}%")
                        ->orWhere('renter_whatsapp', 'like', "%{$search}%");
                });
            })
            ->when(in_array($status, self::STATUSES, true), fn (Builder $query): Builder => $query->where('status', $status))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $owner, array $data): RentalRecord
    {
        $listing = $this->selectableListing($owner, (int) $data['listing_id']);

        return DB::transaction(function () use ($owner, $data, $listing): RentalRecord {
            $record = $owner->rentalRecords()->create([
                'listing_id' => $listing->id,
                'equipment_name_snapshot' => $listing->equipment_name,
                'renter_name' => $data['renter_name'],
                'renter_whatsapp' => $data['renter_whatsapp'] ?? null,
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'status' => $data['status'],
                'notes' => $data['notes'] ?? null,
            ]);

            $this->audit($owner, 'rental_record.created', $record, null, $this->snapshot($record));

            return $record;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $owner, RentalRecord $record, array $data): RentalRecord
    {
        $old = $this->snapshot($record);

        return DB::transaction(function () use ($owner, $record, $data, $old): RentalRecord {
            $record->fill([
                'renter_name' => $data['renter_name'],
                'renter_whatsapp' => $data['renter_whatsapp'] ?? null,
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'status' => $data['status'],
                'notes' => $data['notes'] ?? null,
            ])->save();

            $new = $this->snapshot($record);

            if ($old !== $new) {
                $this->audit(
                    $owner,
                    'rental_record.updated',
                    $record,
                    $this->changed($new, $old),
                    $this->changed($old, $new),
                );
            }

            return $record;
        });
    }

    public function updateStatus(User $owner, RentalRecord $record, string $status): RentalRecord
    {
        if ($record->status === $status) {
            return $record;
        }

        return DB::transaction(function () use ($owner, $record, $status): RentalRecord {
            $previous = $record->status;
            $record->status = $status;
            $record->save();

            $this->audit(
                $owner,
                'rental_record.status_updated',
                $record,
                ['status' => $previous],
                ['status' => $status],
            );

            return $record;
        });
    }

    public function delete(User $owner, RentalRecord $record): void
    {
        $old = $this->snapshot($record);

        DB::transaction(function () use ($owner, $record, $old): void {
            $this->audit($owner, 'rental_record.deleted', $record, $old, null);
            $record->delete();
        });
    }

    /**
     * @return array<int, string>
     */
    public function listingOptions(User $owner): array
    {
        return $owner->listings()
            ->whereIn('status', self::SELECTABLE_LISTING_STATUSES)
            ->orderBy('equipment_name')
            ->pluck('equipment_name', 'id')
            ->all();
    }

    private function selectableListing(User $owner, int $listingId): Listing
    {
        $listing = $owner->listings()
            ->whereIn('status', self::SELECTABLE_LISTING_STATUSES)
            ->find($listingId);

        if ($listing === null) {
            throw ValidationException::withMessages([
                'listing_id' => 'The selected listing is not available for rental records.',
            ]);
        }

        return $listing;
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(RentalRecord $record): array
    {
        return [
            'listing_id' => $record->listing_id,
            'equipment_name_snapshot' => $record->equipment_name_snapshot,
            'renter_name' => $record->renter_name,
            'renter_whatsapp' => $record->renter_whatsapp,
            'start_date' => $record->start_date->format('Y-m-d'),
            'end_date' => $record->end_date->format('Y-m-d'),
            'status' => $record->status,
            'notes' => $record->notes,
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
    private function audit(User $actor, string $action, RentalRecord $record, ?array $old, ?array $new): void
    {
        AuditLog::create([
            'actor_id' => $actor->id,
            'actor_username' => (string) ($actor->username ?? ''),
            'actor_role' => $actor->role,
            'action' => $action,
            'target_type' => RentalRecord::class,
            'target_id' => $record->id,
            'old_values' => $old,
            'new_values' => $new,
        ]);
    }
}
