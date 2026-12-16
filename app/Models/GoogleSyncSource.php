<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class GoogleSyncSource extends Model
{
    protected $fillable = ['business_id', 'connection_id', 'source_key', 'public_id', 'options', 'enabled'];

    protected function casts(): array
    {
        return ['options' => 'array', 'report' => 'array', 'enabled' => 'boolean', 'synced_at' => 'datetime'];
    }

    public function connection(): BelongsTo
    {
        return $this->belongsTo(IntegrationConnection::class, 'connection_id');
    }
}
