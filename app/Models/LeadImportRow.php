<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadImportRow extends Model
{
    use HasFactory;

    protected $table = 'lead_import_rows';

    public $timestamps = true;

    protected $fillable = [
        'lead_import_id',
        'row_number',
        'raw_data',
        'lead_id',
        'status',
        'error_messages',
    ];

    protected function casts(): array
    {
        return [
            'lead_import_id' => 'integer',
            'row_number' => 'integer',
            'raw_data' => 'array',
            'lead_id' => 'integer',
            'error_messages' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function leadImport(): BelongsTo
    {
        return $this->belongsTo(LeadImport::class, 'lead_import_id');
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }
}
