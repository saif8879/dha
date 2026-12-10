<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsappTemplate extends Model
{
    use HasFactory;

    protected $table = 'whatsapp_templates';

    public $timestamps = true;

    protected $fillable = [
        'business_id',
        'whatsapp_account_id',
        'provider_template_id',
        'name',
        'language_code',
        'category',
        'header_type',
        'header_content',
        'body_text',
        'footer_text',
        'buttons',
        'variables',
        'status',
        'rejection_reason',
        'last_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'whatsapp_account_id' => 'integer',
            'header_content' => 'array',
            'buttons' => 'array',
            'variables' => 'array',
            'last_synced_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function whatsappAccount(): BelongsTo
    {
        return $this->belongsTo(WhatsappAccount::class, 'whatsapp_account_id');
    }
}
