<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessSetting extends Model
{
    use HasFactory;

    protected $table = 'business_settings';

    public $timestamps = true;

    protected $fillable = [
        'business_id',
        'auto_assignment_enabled',
        'default_assignment_mode',
        'lead_duplicate_window_days',
        'default_followup_minutes',
        'ai_auto_reply_enabled',
        'ai_confidence_threshold',
        'human_takeover_keywords',
        'quiet_hours_start',
        'quiet_hours_end',
        'customer_data_retention_days',
        'settings',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'auto_assignment_enabled' => 'boolean',
            'lead_duplicate_window_days' => 'integer',
            'default_followup_minutes' => 'integer',
            'ai_auto_reply_enabled' => 'boolean',
            'ai_confidence_threshold' => 'decimal:2',
            'human_takeover_keywords' => 'array',
            'customer_data_retention_days' => 'integer',
            'settings' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }
}
