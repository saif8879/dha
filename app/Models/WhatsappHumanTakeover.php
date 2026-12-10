<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsappHumanTakeover extends Model
{
    use HasFactory;

    protected $table = 'whatsapp_human_takeovers';

    public $timestamps = true;

    protected $fillable = [
        'business_id',
        'conversation_id',
        'requested_by_type',
        'requested_by_user_id',
        'assigned_to',
        'reason',
        'started_at',
        'ended_at',
        'resolution',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'conversation_id' => 'integer',
            'requested_by_user_id' => 'integer',
            'assigned_to' => 'integer',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(WhatsappConversation::class, 'conversation_id');
    }

    public function requestedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_user_id');
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}
