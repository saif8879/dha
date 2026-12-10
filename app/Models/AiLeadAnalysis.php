<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiLeadAnalysis extends Model
{
    use HasFactory;

    protected $table = 'ai_lead_analyses';

    public $timestamps = true;

    protected $fillable = [
        'business_id',
        'lead_id',
        'conversation_id',
        'ai_generation_id',
        'temperature',
        'score',
        'sentiment',
        'intent',
        'budget_detected',
        'location_detected',
        'timeline_detected',
        'summary',
        'recommended_action',
        'analysis',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'lead_id' => 'integer',
            'conversation_id' => 'integer',
            'ai_generation_id' => 'integer',
            'score' => 'decimal:4',
            'analysis' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(WhatsappConversation::class, 'conversation_id');
    }

    public function aiGeneration(): BelongsTo
    {
        return $this->belongsTo(AiGeneration::class, 'ai_generation_id');
    }
}
