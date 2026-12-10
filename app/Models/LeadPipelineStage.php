<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadPipelineStage extends Model
{
    use HasFactory;

    protected $table = 'lead_pipeline_stages';

    public $timestamps = true;

    protected $fillable = [
        'pipeline_id',
        'lead_status_id',
        'name',
        'code',
        'color',
        'sort_order',
        'win_probability',
        'is_won',
        'is_lost',
    ];

    protected function casts(): array
    {
        return [
            'pipeline_id' => 'integer',
            'lead_status_id' => 'integer',
            'sort_order' => 'integer',
            'win_probability' => 'decimal:2',
            'is_won' => 'boolean',
            'is_lost' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function pipeline(): BelongsTo
    {
        return $this->belongsTo(LeadPipeline::class, 'pipeline_id');
    }

    public function leadStatus(): BelongsTo
    {
        return $this->belongsTo(LeadStatus::class, 'lead_status_id');
    }
}
