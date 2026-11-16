<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $price = $this->input('rental_price');
        $unit = $this->input('rental_price_unit');

        $this->merge([
            'rental_price' => is_string($price) ? trim($price) : $price,
            'rental_price_unit' => match (true) {
                ! $this->filled('rental_price_unit') => null,
                is_string($unit) => trim($unit),
                default => $unit,
            },
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'equipment_name' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string'],
            'condition' => ['required', Rule::in(['good', 'minor_defect', 'major_defect'])],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'region_id' => ['required', 'integer', 'exists:regions,id'],
            'rental_price' => ['required', 'integer', 'min:0', 'max:9999999999'],
            'rental_price_unit' => ['required', 'string', 'max:20'],
            'rental_terms' => ['nullable', 'string'],
            'area_detail' => ['required', 'string', 'max:150'],
            'status' => ['required', Rule::in(['published', 'unavailable'])],
            'photos' => ['array', 'max:5', Rule::requiredIf($this->input('status') === 'published')],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
