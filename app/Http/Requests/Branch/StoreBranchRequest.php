<?php

namespace App\Http\Requests\Branch;

use Illuminate\Foundation\Http\FormRequest;

class StoreBranchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:190'],
            'address' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email:rfc', 'max:190'],
            'phone' => ['nullable', 'regex:/^[0-9]{8,15}$/', 'max:20'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_head_office' => ['nullable', 'boolean'],
        ];
    }
}
