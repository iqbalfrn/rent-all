<?php

namespace App\Models;

use Database\Factories\RentalRecordFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'owner_id',
    'listing_id',
    'equipment_name_snapshot',
    'renter_name',
    'renter_whatsapp',
    'start_date',
    'end_date',
    'status',
    'notes',
])]
class RentalRecord extends Model
{
    /** @use HasFactory<RentalRecordFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    /**
     * Equipment owner (user) of this rental record.
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * Associated listing (nullable; preserves historical record if listing is deleted).
     */
    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class, 'listing_id');
    }
}
