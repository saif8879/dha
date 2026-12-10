<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeedbackResponse extends Model
{
    use HasFactory;

    protected $table = 'feedback_responses';

    public $timestamps = false;

    protected $fillable = [
        'feedback_request_id',
        'rating',
        'nps_score',
        'response_data',
        'comment',
        'sentiment',
        'potential_score',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'feedback_request_id' => 'integer',
            'rating' => 'decimal:2',
            'nps_score' => 'integer',
            'response_data' => 'array',
            'potential_score' => 'decimal:4',
        ];
    }

    public function feedbackRequest(): BelongsTo
    {
        return $this->belongsTo(FeedbackRequest::class, 'feedback_request_id');
    }
}
