<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadCustomFieldValue extends Model
{
    use HasFactory;

    protected $table = 'lead_custom_field_values';

    public $timestamps = true;

    protected $fillable = [
        'lead_id',
        'custom_field_id',
        'value_text',
        'value_number',
        'value_date',
        'value_json',
    ];

    protected function casts(): array
    {
        return [
            'lead_id' => 'integer',
            'custom_field_id' => 'integer',
            'value_number' => 'decimal:6',
            'value_date' => 'date',
            'value_json' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }

    public function customField(): BelongsTo
    {
        return $this->belongsTo(LeadCustomField::class, 'custom_field_id');
    }
}
