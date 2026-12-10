<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentPrompt extends Model
{
    use HasFactory;

    protected $table = 'content_prompts';

    public $timestamps = false;

    protected $fillable = [
        'content_project_id',
        'prompt_type',
        'prompt',
        'negative_prompt',
        'parameters',
        'ai_generation_id',
        'created_by',
    ];

    protected static function booted(): void
    {
        static::created(function (ContentPrompt $prompt): void {
            if ($prompt->ai_generation_id) {
                AiGenerationAudit::where('ai_generation_id', $prompt->ai_generation_id)
                    ->update(['prompt_text' => $prompt->prompt, 'updated_at' => now()]);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'content_project_id' => 'integer',
            'parameters' => 'array',
            'ai_generation_id' => 'integer',
            'created_by' => 'integer',
        ];
    }

    public function contentProject(): BelongsTo
    {
        return $this->belongsTo(ContentProject::class, 'content_project_id');
    }

    public function aiGeneration(): BelongsTo
    {
        return $this->belongsTo(AiGeneration::class, 'ai_generation_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
