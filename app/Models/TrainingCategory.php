<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrainingCategory extends Model
{
    use HasFactory;

    protected $table = 'training_categories';

    public $timestamps = true;

    protected $fillable = [
        'business_category_id',
        'code',
        'name',
        'weight_percentage',
        'sort_order',
        'is_required',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'business_category_id' => 'integer',
            'weight_percentage' => 'decimal:2',
            'sort_order' => 'integer',
            'is_required' => 'boolean',
            'is_active' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function businessCategory(): BelongsTo
    {
        return $this->belongsTo(BusinessCategory::class, 'business_category_id');
    }
}
