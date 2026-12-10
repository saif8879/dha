<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class WhatsappConversation extends Model
{
    use HasFactory;

    protected $table = 'whatsapp_conversations';

    public $timestamps = true;

    protected $fillable = [
        'public_id',
        'business_id',
        'branch_id',
        'whatsapp_account_id',
        'whatsapp_contact_id',
        'customer_id',
        'lead_id',
        'assigned_to',
        'status',
        'handling_mode',
        'ai_enabled',
        'started_at',
        'last_message_at',
        'human_takeover_at',
        'resolved_at',
        'closed_at',
        'summary',
        'sentiment',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'branch_id' => 'integer',
            'whatsapp_account_id' => 'integer',
            'whatsapp_contact_id' => 'integer',
            'customer_id' => 'integer',
            'lead_id' => 'integer',
            'assigned_to' => 'integer',
            'ai_enabled' => 'boolean',
            'started_at' => 'datetime',
            'last_message_at' => 'datetime',
            'human_takeover_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
            'metadata' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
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

    public function whatsappAccount(): BelongsTo
    {
        return $this->belongsTo(WhatsappAccount::class, 'whatsapp_account_id');
    }

    public function whatsappContact(): BelongsTo
    {
        return $this->belongsTo(WhatsappContact::class, 'whatsapp_contact_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(WhatsappMessage::class, 'conversation_id');
    }

    public function lastMessage(): HasOne
    {
        return $this->hasOne(WhatsappMessage::class, 'conversation_id')->latestOfMany();
    }
}
