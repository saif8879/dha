<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerSpecialDate extends Model
{
    use HasFactory;

    protected $table = 'customer_special_dates';

    public $timestamps = true;

    protected $fillable = [
        'customer_id',
        'event_type',
        'event_name',
        'event_date',
        'recurs_yearly',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'customer_id' => 'integer',
            'event_date' => 'date',
            'recurs_yearly' => 'boolean',
            'is_active' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }
}
