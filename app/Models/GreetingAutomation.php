<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GreetingAutomation extends Model
{
    use HasFactory;

    protected $table = 'greeting_automations';

    public $timestamps = false;

    protected $fillable = [
        'business_id',
        'branch_id',
        'event_type',
        'name',
        'whatsapp_template_id',
        'message_prompt',
        'send_time',
        'days_before',
        'offer_details',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'branch_id' => 'integer',
            'whatsapp_template_id' => 'integer',
            'days_before' => 'integer',
            'offer_details' => 'array',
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

    public function whatsappTemplate(): BelongsTo
    {
        return $this->belongsTo(WhatsappTemplate::class, 'whatsapp_template_id');
    }
}
