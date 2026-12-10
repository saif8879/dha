<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadFollowup extends Model
{
    use HasFactory;

    protected $table = 'lead_followups';

    public $timestamps = true;

    protected $fillable = [
        'business_id',
        'branch_id',
        'lead_id',
        'assigned_to',
        'created_by',
        'followup_type',
        'scheduled_at',
        'completed_at',
        'status',
        'outcome',
        'notes',
        'auto_reply_enabled',
        'auto_reply_message',
        'auto_reply_status',
        'auto_reply_attempts',
        'auto_reply_message_id',
        'auto_reply_sent_at',
        'auto_reply_error',
        'reminder_sent_at',
        'reminder_at',
        'reminder_minutes',
        'rescheduled_from_id',
        'rescheduled_at',
        'result_note',
        'request_key',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'branch_id' => 'integer',
            'lead_id' => 'integer',
            'assigned_to' => 'integer',
            'created_by' => 'integer',
            'auto_reply_enabled' => 'boolean',
            'auto_reply_attempts' => 'integer',
            'auto_reply_message_id' => 'integer',
            'scheduled_at' => 'datetime',
            'completed_at' => 'datetime',
            'auto_reply_sent_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
            'reminder_at' => 'datetime',
            'rescheduled_at' => 'datetime',
            'reminder_minutes' => 'integer',
            'rescheduled_from_id' => 'integer',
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

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
