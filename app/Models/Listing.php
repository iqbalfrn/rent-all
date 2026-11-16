<?php

namespace App\Models;

use Database\Factories\ListingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'owner_id',
    'category_id',
    'region_id',
    'equipment_name',
    'description',
    'condition',
    'rental_price',
    'rental_price_unit',
    'rental_terms',
    'area_detail',
    'status',
    'suspended_from_status',
    'suspend_reason_category',
    'suspend_reason_details',
])]
class Listing extends Model
{
    /** @use HasFactory<ListingFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rental_price' => 'decimal:2',
        ];
    }

    /**
     * Equipment owner (user) of this listing.
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * Category assigned to this listing.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    /**
     * Geographical region of this listing.
     */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'region_id');
    }

    /**
     * Uploaded equipment images, ordered by sort_order.
     */
    public function images(): HasMany
    {
        return $this->hasMany(ListingImage::class, 'listing_id')->orderBy('sort_order');
    }

    /**
     * Rental records associated with this listing.
     */
    public function rentalRecords(): HasMany
    {
        return $this->hasMany(RentalRecord::class, 'listing_id');
    }
}
