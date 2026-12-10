<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiGenerationAudit extends Model
{
    protected $fillable = [
        'ai_generation_id', 'business_id', 'branch_id', 'user_id',
        'provider_id', 'model_id', 'generation_type', 'status',
        'input_json', 'prompt_text', 'response_text', 'response_json',
        'input_tokens', 'output_tokens', 'total_tokens',
        'provider_cost_minor', 'provider_currency', 'credits_charged',
        'credit_value_inr_minor', 'requested_at', 'started_at', 'responded_at',
        'duration_ms', 'error_message',
    ];

    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
            'started_at' => 'datetime',
            'responded_at' => 'datetime',
            'input_tokens' => 'integer',
            'output_tokens' => 'integer',
            'total_tokens' => 'integer',
            'provider_cost_minor' => 'integer',
            'credits_charged' => 'integer',
            'credit_value_inr_minor' => 'integer',
            'duration_ms' => 'integer',
        ];
    }
}
