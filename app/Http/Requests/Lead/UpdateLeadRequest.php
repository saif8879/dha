<?php

namespace App\Http\Requests\Lead;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'first_name' => ['sometimes', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:190'],
            'mobile' => ['sometimes', 'required', 'regex:/^[0-9]{7,15}$/'],
            'status_id' => ['sometimes', 'integer', 'exists:lead_statuses,id'],
        ];
    }
}
