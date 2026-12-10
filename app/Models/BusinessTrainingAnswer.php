<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessTrainingAnswer extends Model
{
    use HasFactory;

    protected $table = 'business_training_answers';

    public $timestamps = true;

    protected $fillable = [
        'training_session_id',
        'question_id',
        'answer_text',
        'answer_json',
        'answered_by',
        'ai_normalized_answer',
        'approval_status',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'training_session_id' => 'integer',
            'question_id' => 'integer',
            'answer_json' => 'array',
            'answered_by' => 'integer',
            'approved_by' => 'integer',
            'approved_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function trainingSession(): BelongsTo
    {
        return $this->belongsTo(BusinessTrainingSession::class, 'training_session_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(TrainingQuestion::class, 'question_id');
    }

    public function answeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'answered_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
