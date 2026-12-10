<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionChange extends Model
{
    use HasFactory;

    protected $table = 'subscription_changes';

    public $timestamps = false;

    protected $fillable = [
        'subscription_id',
        'old_plan_id',
        'new_plan_id',
        'change_type',
        'effective_at',
        'proration_amount_minor',
        'requested_by',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'subscription_id' => 'integer',
            'old_plan_id' => 'integer',
            'new_plan_id' => 'integer',
            'proration_amount_minor' => 'integer',
            'requested_by' => 'integer',
            'metadata' => 'array',
        ];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class, 'subscription_id');
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
