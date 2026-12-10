<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessAiSetting extends Model
{
    use HasFactory;

    protected $table = 'business_ai_settings';

    public $timestamps = true;

    protected $fillable = [
        'business_id',
        'branch_id',
        'chat_model_id',
        'embedding_model_id',
        'image_model_id',
        'video_model_id',
        'temperature',
        'max_output_tokens',
        'system_instructions',
        'confidence_threshold',
        'auto_reply_enabled',
        'fallback_to_human',
        'settings',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'branch_id' => 'integer',
            'chat_model_id' => 'integer',
            'embedding_model_id' => 'integer',
            'image_model_id' => 'integer',
            'video_model_id' => 'integer',
            'temperature' => 'decimal:3',
            'max_output_tokens' => 'integer',
            'confidence_threshold' => 'decimal:2',
            'auto_reply_enabled' => 'boolean',
            'fallback_to_human' => 'boolean',
            'settings' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function chatModel(): BelongsTo
    {
        return $this->belongsTo(AiModel::class, 'chat_model_id');
    }

    public function embeddingModel(): BelongsTo
    {
        return $this->belongsTo(AiModel::class, 'embedding_model_id');
    }

    public function imageModel(): BelongsTo
    {
        return $this->belongsTo(AiModel::class, 'image_model_id');
    }

    public function videoModel(): BelongsTo
    {
        return $this->belongsTo(AiModel::class, 'video_model_id');
    }
}
