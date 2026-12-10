<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KnowledgeDocument extends Model
{
    use HasFactory;

    protected $table = 'knowledge_documents';

    public $timestamps = true;

    protected $fillable = [
        'knowledge_source_id',
        'business_id',
        'branch_id',
        'title',
        'content',
        'normalized_content',
        'language_code',
        'approval_status',
        'approved_by',
        'approved_at',
        'version',
    ];

    protected function casts(): array
    {
        return [
            'knowledge_source_id' => 'integer',
            'business_id' => 'integer',
            'branch_id' => 'integer',
            'approved_by' => 'integer',
            'approved_at' => 'datetime',
            'version' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function knowledgeSource(): BelongsTo
    {
        return $this->belongsTo(KnowledgeSource::class, 'knowledge_source_id');
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function chunks(): HasMany
    {
        return $this->hasMany(KnowledgeChunk::class, 'knowledge_document_id');
    }
}
