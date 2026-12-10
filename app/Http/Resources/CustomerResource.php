<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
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
            'lifecycle_status' => $this->lifecycle_status,
            'engagement_score' => $this->engagement_score,
            'whatsapp_opt_in' => $this->whatsapp_opt_in,
            'last_interaction_at' => $this->last_interaction_at,
        ];
    }
}
