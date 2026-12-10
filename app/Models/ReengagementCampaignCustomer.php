<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReengagementCampaignCustomer extends Model
{
    use HasFactory;

    protected $table = 'reengagement_campaign_customers';

    public $timestamps = false;

    protected $fillable = [
        'campaign_id',
        'customer_id',
        'score_at_selection',
        'status',
        'scheduled_at',
        'sent_at',
        'responded_at',
        'converted_lead_id',
        'failure_reason',
    ];

    protected function casts(): array
    {
        return [
            'campaign_id' => 'integer',
            'customer_id' => 'integer',
            'converted_lead_id' => 'integer',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(AdCampaign::class, 'campaign_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }
}
