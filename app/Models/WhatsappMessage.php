<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsappMessage extends Model
{
    use HasFactory;

    protected $table = 'whatsapp_messages';

    public $timestamps = true;

    protected $fillable = [
        'public_id',
        'business_id',
        'conversation_id',
        'whatsapp_account_id',
        'provider_message_id',
        'reply_to_message_id',
        'direction',
        'sender_type',
        'sender_user_id',
        'message_type',
        'text_body',
        'media_id',
        'media_url',
        'template_name',
        'status',
        'sent_at',
        'delivered_at',
        'read_at',
        'failed_at',
        'failure_code',
        'failure_message',
        'ai_generation_id',
        'credit_transaction_id',
        'provider_payload',
    ];

    protected $hidden = [
        'provider_payload',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'conversation_id' => 'integer',
            'whatsapp_account_id' => 'integer',
            'reply_to_message_id' => 'integer',
            'sender_user_id' => 'integer',
            'sent_at' => 'datetime',
            'delivered_at' => 'datetime',
            'read_at' => 'datetime',
            'failed_at' => 'datetime',
            'ai_generation_id' => 'integer',
            'credit_transaction_id' => 'integer',
            'provider_payload' => 'array',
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

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(WhatsappConversation::class, 'conversation_id');
    }

    public function whatsappAccount(): BelongsTo
    {
        return $this->belongsTo(WhatsappAccount::class, 'whatsapp_account_id');
    }

    public function senderUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_user_id');
    }

    public function aiGeneration(): BelongsTo
    {
        return $this->belongsTo(AiGeneration::class, 'ai_generation_id');
    }

    public function creditTransaction(): BelongsTo
    {
        return $this->belongsTo(CreditTransaction::class, 'credit_transaction_id');
    }
}
