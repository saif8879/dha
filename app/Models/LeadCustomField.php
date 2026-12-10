<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadCustomField extends Model
{
    use HasFactory;

    protected $table = 'lead_custom_fields';

    public $timestamps = true;

    protected $fillable = [
        'business_id',
        'name',
        'field_key',
        'field_type',
        'options',
        'is_required',
        'is_searchable',
        'sort_order',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'options' => 'array',
            'is_required' => 'boolean',
            'is_searchable' => 'boolean',
            'sort_order' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }
}
