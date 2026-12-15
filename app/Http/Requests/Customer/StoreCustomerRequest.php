<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class StoreCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('linkedin_profile_url')) {
            $this->merge(['linkedin_profile_url' => \App\Rules\LinkedInProfileUrl::normalize($this->input('linkedin_profile_url'))]);
        }
    }

    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:190'],
            'linkedin_profile_url' => ['nullable', 'string', 'max:300', new \App\Rules\LinkedInProfileUrl],
            'mobile' => ['nullable', 'string', 'max:20'],
            'whatsapp_opt_in' => ['boolean'],
        ];
    }
}
