<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeedbackForm extends Model
{
    use HasFactory;

    protected $table = 'feedback_forms';

    public $timestamps = false;

    protected $fillable = [
        'business_id',
        'name',
        'trigger_type',
        'questions',
        'whatsapp_template_id',
        'is_default',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'questions' => 'array',
            'whatsapp_template_id' => 'integer',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function whatsappTemplate(): BelongsTo
    {
        return $this->belongsTo(WhatsappTemplate::class, 'whatsapp_template_id');
    }
}
