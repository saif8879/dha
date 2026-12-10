<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerPreference extends Model
{
    use HasFactory;

    protected $table = 'customer_preferences';

    public $timestamps = true;

    protected $fillable = [
        'customer_id',
        'preferred_contact_channel',
        'preferred_contact_time_start',
        'preferred_contact_time_end',
        'interests',
        'communication_frequency',
        'do_not_call',
        'do_not_email',
        'do_not_whatsapp',
        'settings',
    ];

    protected function casts(): array
    {
        return [
            'customer_id' => 'integer',
            'interests' => 'array',
            'do_not_call' => 'boolean',
            'do_not_email' => 'boolean',
            'do_not_whatsapp' => 'boolean',
            'settings' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }
}
