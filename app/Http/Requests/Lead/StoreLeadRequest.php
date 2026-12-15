<?php

namespace App\Http\Requests\Lead;

use App\Rules\MobileNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class StoreLeadRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $email = Str::lower(trim((string) $this->input('email', '')));
        $mobile = preg_replace('/\D+/', '', (string) $this->input('mobile', ''));
        $countryCode = trim((string) $this->input('mobile_country_code', '+91')) ?: '+91';
        $countryDigits = preg_replace('/\D+/', '', $countryCode);
        if (
            $mobile !== ''
            && $countryDigits !== ''
            && str_starts_with($mobile, $countryDigits)
            // A 10-digit Indian number may itself start with 91, so the code is cut only when a full number is left.
            && strlen($mobile) - strlen($countryDigits) >= ($countryDigits === '91' ? 10 : 7)
        ) {
            $mobile = substr($mobile, strlen($countryDigits));
        }

        $this->merge([
            'email' => $email !== '' ? $email : null,
            'mobile' => $mobile !== '' ? $mobile : null,
            'mobile_country_code' => $countryCode,
            'linkedin_profile_url' => \App\Rules\LinkedInProfileUrl::normalize($this->input('linkedin_profile_url')),
        ]);
    }

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'mobile_country_code' => ['nullable', 'string', 'max:8'],
            'mobile' => ['required', new MobileNumber($this->input('mobile_country_code'))],
            'email' => ['nullable', 'email', 'max:190'],
            'company_name' => ['nullable', 'string', 'max:190'],
            'linkedin_profile_url' => ['nullable', 'string', 'max:300', new \App\Rules\LinkedInProfileUrl],
            'requirement' => ['required', 'string', 'max:5000'],
            'branch_id' => ['nullable', 'string', 'max:26'],
            'pipeline_id' => ['nullable', 'string', 'max:26'],
            'stage_id' => ['nullable', 'integer'],
            'status_id' => ['nullable', 'integer'],
            'source_id' => ['nullable', 'integer'],
            'assigned_to_id' => ['nullable', 'string', 'max:26'],
            'budget_min' => ['nullable', 'numeric', 'min:0'],
            'budget_max' => ['nullable', 'numeric', 'gte:budget_min'],
            'currency' => ['nullable', 'string', 'size:3'],
            'location' => ['nullable', 'string', 'max:255'],
            'expected_purchase_at' => ['nullable', 'date'],
            'priority' => ['nullable', 'in:LOW,NORMAL,HIGH,CRITICAL,low,normal,high,critical'],
            'next_follow_up' => ['nullable', 'date'],
        ];
    }
}
