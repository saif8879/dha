<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadTag extends Model
{
    use HasFactory;

    protected $table = 'lead_tags';

    public $timestamps = true;

    protected $fillable = [
        'business_id',
        'name',
        'color',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }
}
