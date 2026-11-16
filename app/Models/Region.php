<?php

namespace App\Models;

use Database\Factories\RegionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'parent_id',
    'name',
    'slug',
    'status',
])]
class Region extends Model
{
    /** @use HasFactory<RegionFactory> */
    use HasFactory;

    /**
     * Parent region (if this is a sub-region / district).
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'parent_id');
    }

    /**
     * Child sub-regions under this region.
     */
    public function children(): HasMany
    {
        return $this->hasMany(Region::class, 'parent_id');
    }

    /**
     * Equipment listings located in this region.
     */
    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class, 'region_id');
    }

    /**
     * Active itself and, when present, under an active parent.
     */
    public function isEffectivelyActive(): bool
    {
        return $this->status === 'active'
            && ($this->parent === null || $this->parent->status === 'active');
    }
}
