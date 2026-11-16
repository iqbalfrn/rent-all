<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SuspendListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $details = $this->input('reason_details');

        $this->merge([
            'reason_details' => is_string($details) && trim($details) !== '' ? trim($details) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason_category' => ['required', 'string', Rule::in(array_keys(config('listing_moderation.reason_categories')))],
            'reason_details' => ['nullable', 'string', 'max:'.config('listing_moderation.reason_details_max')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason_category.in' => 'The selected suspension reason category is not supported.',
        ];
    }
}
