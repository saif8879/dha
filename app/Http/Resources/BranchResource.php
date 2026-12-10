<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BranchResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'public_id' => $this->public_id,
            'code' => $this->code,
            'name' => $this->name,
            'email' => $this->email,
            'phone_country_code' => $this->phone_country_code,
            'phone' => $this->phone,
            'description' => $this->description,
            'timezone' => $this->timezone,
            'is_head_office' => $this->is_head_office,
            'status' => $this->status,
        ];
    }
}
