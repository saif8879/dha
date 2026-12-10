<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiModel extends Model
{
    use HasFactory;

    protected $table = 'ai_models';

    public $timestamps = true;

    protected $fillable = [
        'provider_id',
        'code',
        'name',
        'model_type',
        'context_window',
        'input_cost_units',
        'output_cost_units',
        'supports_tools',
        'supports_vision',
        'is_active',
        'settings',
    ];

    protected function casts(): array
    {
        return [
            'provider_id' => 'integer',
            'context_window' => 'integer',
            'input_cost_units' => 'integer',
            'output_cost_units' => 'integer',
            'supports_tools' => 'boolean',
            'supports_vision' => 'boolean',
            'is_active' => 'boolean',
            'settings' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(AiProvider::class, 'provider_id');
    }
}
