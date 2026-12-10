<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountDeletionRequest extends Model
{
    use HasFactory;

    protected $table = 'account_deletion_requests';

    protected $fillable = [
        'public_id',
        'user_id',
        'business_id',
        'scope',
        'reason',
        'status',
        'requested_at',
        'scheduled_deletion_at',
        'cancelled_at',
        'completed_at',
        'failure_reason',
        'processed_by',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'business_id' => 'integer',
            'processed_by' => 'integer',
            'requested_at' => 'datetime',
            'scheduled_deletion_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
