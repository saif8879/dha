<?php

namespace App\Http\Requests\Business;

use Illuminate\Foundation\Http\FormRequest;

class StoreBusinessRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $website = trim((string) $this->input('website_url', ''));
        if ($website !== '' && ! preg_match('#^https?://#i', $website)) {
            $website = 'https://'.preg_replace('#^www\.#i', '', $website);
        }

        $gstNumber = strtoupper(trim((string) $this->input('gst_number', '')));
        $this->merge([
            'website_url' => $website !== '' ? $website : null,
            'gst_number' => $gstNumber !== '' ? $gstNumber : null,
        ]);
    }

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:190'],
            'category_public_id' => ['required', 'string', 'exists:business_categories,public_id'],
            'legal_name' => ['nullable', 'string', 'max:190'],
            'address' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'website_url' => ['nullable', 'url:http,https', 'max:500'],
            'email' => ['nullable', 'email:rfc', 'max:190'],
            'phone_country_code' => ['nullable', 'regex:/^\+[1-9]\d{0,3}$/', 'max:8'],
            'phone' => ['nullable', 'regex:/^[0-9]{8,15}$/', 'max:20'],
            'gst_number' => ['nullable', 'string', 'max:30'],
            'registration_number' => ['nullable', 'string', 'max:100'],
        ];
    }
}
