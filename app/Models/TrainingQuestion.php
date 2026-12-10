<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrainingQuestion extends Model
{
    use HasFactory;

    protected $table = 'training_questions';

    public $timestamps = true;

    protected $fillable = [
        'business_id',
        'business_category_id',
        'training_category_id',
        'question',
        'help_text',
        'answer_type',
        'options',
        'is_ai_generated',
        'is_required',
        'sort_order',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'business_category_id' => 'integer',
            'training_category_id' => 'integer',
            'options' => 'array',
            'is_ai_generated' => 'boolean',
            'is_required' => 'boolean',
            'sort_order' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function businessCategory(): BelongsTo
    {
        return $this->belongsTo(BusinessCategory::class, 'business_category_id');
    }

    public function trainingCategory(): BelongsTo
    {
        return $this->belongsTo(TrainingCategory::class, 'training_category_id');
    }
}
