<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GeneratedAsset extends Model
{
    use HasFactory;

    protected $table = 'generated_assets';

    public $timestamps = false;

    protected $fillable = [
        'public_id',
        'business_id',
        'content_project_id',
        'content_prompt_id',
        'asset_type',
        'provider_id',
        'model_id',
        'file_path',
        'thumbnail_path',
        'mime_type',
        'width',
        'height',
        'duration_seconds',
        'file_size',
        'status',
        'ai_generation_id',
        'credit_transaction_id',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'content_project_id' => 'integer',
            'content_prompt_id' => 'integer',
            'provider_id' => 'integer',
            'model_id' => 'integer',
            'ai_generation_id' => 'integer',
            'credit_transaction_id' => 'integer',
            'metadata' => 'array',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function contentProject(): BelongsTo
    {
        return $this->belongsTo(ContentProject::class, 'content_project_id');
    }

    public function contentPrompt(): BelongsTo
    {
        return $this->belongsTo(ContentPrompt::class, 'content_prompt_id');
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(AiProvider::class, 'provider_id');
    }

    public function model(): BelongsTo
    {
        return $this->belongsTo(AiModel::class, 'model_id');
    }

    public function aiGeneration(): BelongsTo
    {
        return $this->belongsTo(AiGeneration::class, 'ai_generation_id');
    }

    public function creditTransaction(): BelongsTo
    {
        return $this->belongsTo(CreditTransaction::class, 'credit_transaction_id');
    }
}
