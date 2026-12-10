<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadTagAssignment extends Model
{
    use HasFactory;

    protected $table = 'lead_tag';

    public $timestamps = false;

    protected $fillable = [
        'lead_id',
        'tag_id',
    ];

    protected function casts(): array
    {
        return [
            'lead_id' => 'integer',
            'tag_id' => 'integer',
        ];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }

    public function tag(): BelongsTo
    {
        return $this->belongsTo(LeadTag::class, 'tag_id');
    }
}
