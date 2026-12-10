<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentProject extends Model
{
    use HasFactory;

    protected $table = 'content_projects';

    public $timestamps = false;

    protected $fillable = [
        'public_id',
        'business_id',
        'branch_id',
        'created_by',
        'title',
        'content_type',
        'purpose',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'branch_id' => 'integer',
            'created_by' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
