<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeedbackRequest extends Model
{
    use HasFactory;

    protected $table = 'feedback_requests';

    public $timestamps = false;

    protected $fillable = [
        'public_id',
        'business_id',
        'branch_id',
        'customer_id',
        'lead_id',
        'customer_service_id',
        'feedback_form_id',
        'token_hash',
        'channel',
        'scheduled_at',
        'sent_at',
        'opened_at',
        'completed_at',
        'expires_at',
        'status',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'branch_id' => 'integer',
            'customer_id' => 'integer',
            'lead_id' => 'integer',
            'customer_service_id' => 'integer',
            'feedback_form_id' => 'integer',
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

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }

    public function customerService(): BelongsTo
    {
        return $this->belongsTo(CustomerService::class, 'customer_service_id');
    }

    public function feedbackForm(): BelongsTo
    {
        return $this->belongsTo(FeedbackForm::class, 'feedback_form_id');
    }
}
