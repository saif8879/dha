<?php

namespace App\Http\Requests\Lead;

use App\Rules\MobileNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

class UpdateLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $lead = DB::table('leads')->where('public_id', (string) $this->route('lead'))->first(['mobile_country_code', 'mobile']);

        return [
            'first_name' => ['sometimes', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:190'],
            'mobile' => ['sometimes', 'required', new MobileNumber($lead?->mobile_country_code, $lead?->mobile)],
            'status_id' => ['sometimes', 'integer', 'exists:lead_statuses,id'],
        ];
    }
}
