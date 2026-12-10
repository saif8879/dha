<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeadResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'public_id' => $this->public_id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'email' => $this->email,
            'mobile_country_code' => $this->mobile_country_code,
            'mobile' => $this->mobile,
            'company_name' => $this->company_name,
            'status' => $this->status,
            'priority' => $this->priority,
            'next_followup_at' => $this->next_followup_at,
            'created_at' => $this->created_at,
        ];
    }
}
