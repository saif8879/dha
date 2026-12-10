<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessWorkingHour extends Model
{
    use HasFactory;

    protected $table = 'business_working_hours';

    public $timestamps = true;

    protected $fillable = [
        'business_id',
        'day_of_week',
        'is_closed',
        'opens_at',
        'closes_at',
        'break_start_at',
        'break_end_at',
        'timezone',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'day_of_week' => 'integer',
            'is_closed' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }
}
