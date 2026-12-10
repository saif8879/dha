<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class KnowledgeSource extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'knowledge_sources';

    public $timestamps = true;

    protected $fillable = [
        'public_id',
        'business_id',
        'branch_id',
        'source_type',
        'title',
        'source_url',
        'file_path',
        'mime_type',
        'checksum',
        'status',
        'version',
        'uploaded_by',
        'processed_at',
        'error_message',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'branch_id' => 'integer',
            'version' => 'integer',
            'uploaded_by' => 'integer',
            'processed_at' => 'datetime',
            'metadata' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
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

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(KnowledgeDocument::class, 'knowledge_source_id');
    }
}
