<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegistrationCustomerSource extends Model
{
    use HasFactory;

    protected $table = 'registration_customer_sources';

    public $timestamps = false;

    protected $fillable = [
        'registration_profile_id',
        'customer_source_id',
    ];

    protected function casts(): array
    {
        return [
            'registration_profile_id' => 'integer',
            'customer_source_id' => 'integer',
        ];
    }

    public function registrationProfile(): BelongsTo
    {
        return $this->belongsTo(RegistrationProfile::class, 'registration_profile_id');
    }

    public function customerSource(): BelongsTo
    {
        return $this->belongsTo(CustomerSource::class, 'customer_source_id');
    }
}
