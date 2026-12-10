<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BranchWorkingHour extends Model
{
    use HasFactory;

    protected $table = 'branch_working_hours';

    public $timestamps = true;

    protected $fillable = [
        'branch_id',
        'day_of_week',
        'is_closed',
        'opens_at',
        'closes_at',
        'break_start_at',
        'break_end_at',
    ];

    protected function casts(): array
    {
        return [
            'branch_id' => 'integer',
            'day_of_week' => 'integer',
            'is_closed' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }
}
