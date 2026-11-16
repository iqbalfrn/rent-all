<?php

namespace App\Http\Requests\Owner;

class UpdateListingRequest extends StoreListingRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'photos' => ['array', 'max:5'],
            'remove_photos' => ['array'],
            'remove_photos.*' => ['integer'],
            'photo_positions' => ['array'],
            'photo_positions.*' => ['integer', 'min:1', 'max:5'],
        ]);
    }
}
