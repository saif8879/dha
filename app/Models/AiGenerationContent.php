<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiGenerationContent extends Model
{
    use HasFactory;

    protected $table = 'ai_generation_contents';

    public $timestamps = true;

    protected $fillable = [
        'ai_generation_id',
        'content_type',
        'content',
        'is_encrypted',
        'is_redacted',
    ];

    protected static function booted(): void
    {
        static::created(function (AiGenerationContent $content): void {
            if ($content->content_type === 'text') {
                AiGenerationAudit::where('ai_generation_id', $content->ai_generation_id)
                    ->update(['response_text' => $content->content, 'updated_at' => now()]);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'ai_generation_id' => 'integer',
            'is_encrypted' => 'boolean',
            'is_redacted' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function aiGeneration(): BelongsTo
    {
        return $this->belongsTo(AiGeneration::class, 'ai_generation_id');
    }
}
