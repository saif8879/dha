<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegistrationToolUsage extends Model
{
    use HasFactory;

    protected $table = 'registration_tool_usages';

    public $timestamps = false;

    protected $fillable = [
        'registration_profile_id',
        'tool_id',
        'usage_level',
    ];

    protected function casts(): array
    {
        return [
            'registration_profile_id' => 'integer',
            'tool_id' => 'integer',
        ];
    }

    public function registrationProfile(): BelongsTo
    {
        return $this->belongsTo(RegistrationProfile::class, 'registration_profile_id');
    }

    public function tool(): BelongsTo
    {
        return $this->belongsTo(DhanodeTool::class, 'tool_id');
    }
}
