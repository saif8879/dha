<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BusinessResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'public_id' => $this->public_id,
            'name' => $this->name,
            'legal_name' => $this->legal_name,
            'slug' => $this->slug,
            'logo_path' => $this->logo_path,
            'description' => $this->description,
            'website_url' => $this->website_url,
            'email' => $this->email,
            'phone_country_code' => $this->phone_country_code,
            'phone' => $this->phone,
            'timezone' => $this->timezone,
            'currency_code' => $this->currency_code,
            'status' => $this->status,
        ];
    }
}
