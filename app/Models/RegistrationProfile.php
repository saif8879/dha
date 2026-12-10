<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegistrationProfile extends Model
{
    use HasFactory;

    protected $table = 'registration_profiles';

    public $timestamps = true;

    protected $fillable = [
        'user_id',
        'referral_code_entered',
        'organization_name',
        'team_size_range',
        'current_role_id',
        'heard_from_id',
        'onboarding_step',
        'completed_steps',
        'training_call_requested',
        'training_call_status',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'current_role_id' => 'integer',
            'heard_from_id' => 'integer',
            'onboarding_step' => 'integer',
            'completed_steps' => 'array',
            'training_call_requested' => 'boolean',
            'completed_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function currentRole(): BelongsTo
    {
        return $this->belongsTo(CompanyRole::class, 'current_role_id');
    }

    public function heardFrom(): BelongsTo
    {
        return $this->belongsTo(AcquisitionSource::class, 'heard_from_id');
    }
}
