<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduledCustomerMessage extends Model
{
    use HasFactory;

    protected $table = 'scheduled_customer_messages';

    public $timestamps = false;

    protected $fillable = [
        'business_id',
        'branch_id',
        'customer_id',
        'automation_type',
        'automation_id',
        'channel',
        'scheduled_at',
        'message_content',
        'template_id',
        'status',
        'sent_at',
        'credit_transaction_id',
        'failure_reason',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'branch_id' => 'integer',
            'customer_id' => 'integer',
            'template_id' => 'integer',
            'credit_transaction_id' => 'integer',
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

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(WhatsappTemplate::class, 'template_id');
    }

    public function creditTransaction(): BelongsTo
    {
        return $this->belongsTo(CreditTransaction::class, 'credit_transaction_id');
    }
}
