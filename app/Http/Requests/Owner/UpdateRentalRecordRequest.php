<?php

namespace App\Http\Requests\Owner;

use Illuminate\Support\Arr;

class UpdateRentalRecordRequest extends StoreRentalRecordRequest
{
    /**
     * The listing association and equipment name snapshot are fixed at
     * creation and can never be changed through an update.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return Arr::except(parent::rules(), 'listing_id');
    }
}
