<?php

namespace App\Http\Requests\Owner;

use App\Services\WhatsAppNormalizer;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isOwner();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'address' => is_string($this->input('address')) ? trim($this->input('address')) : $this->input('address'),
            'whatsapp_number' => is_string($this->input('whatsapp_number')) ? trim($this->input('whatsapp_number')) : $this->input('whatsapp_number'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'address' => ['nullable', 'string', 'max:500'],
            'whatsapp_number' => [
                'required',
                'string',
                'max:30',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (app(WhatsAppNormalizer::class)->normalize((string) $value) === null) {
                        $fail('Enter a valid WhatsApp number, e.g. 081234567890 or 6281234567890.');
                    }
                },
            ],
        ];
    }
}
