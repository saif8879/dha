<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeadRemark extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'lead_remarks';

    public $timestamps = true;

    protected $fillable = [
        'business_id',
        'lead_id',
        'user_id',
        'remark',
        'is_pinned',
        'visibility',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'lead_id' => 'integer',
            'user_id' => 'integer',
            'is_pinned' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
