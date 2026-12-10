<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditRateCard extends Model
{
    use HasFactory;

    protected $table = 'credit_rate_cards';

    public $timestamps = false;

    protected $fillable = [
        'feature_code',
        'provider_id',
        'model_id',
        'unit_type',
        'unit_size',
        'credits_per_unit',
        'minimum_credits',
        'effective_from',
        'effective_until',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'provider_id' => 'integer',
            'model_id' => 'integer',
            'unit_size' => 'integer',
            'credits_per_unit' => 'integer',
            'minimum_credits' => 'integer',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(AiProvider::class, 'provider_id');
    }

    public function model(): BelongsTo
    {
        return $this->belongsTo(AiModel::class, 'model_id');
    }
}
