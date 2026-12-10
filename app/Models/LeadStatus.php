<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadStatus extends Model
{
    use HasFactory;

    protected $table = 'lead_statuses';

    public $timestamps = true;

    protected $fillable = [
        'business_id',
        'code',
        'name',
        'category',
        'color',
        'sort_order',
        'is_system',
        'is_final',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'sort_order' => 'integer',
            'is_system' => 'boolean',
            'is_final' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }
}
