<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupportTicket extends Model
{
    use HasFactory;

    protected $table = 'support_tickets';

    public $timestamps = false;

    protected $fillable = [
        'public_id',
        'business_id',
        'user_id',
        'assigned_to',
        'ticket_number',
        'category',
        'subject',
        'description',
        'priority',
        'status',
        'last_response_at',
        'resolved_at',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'user_id' => 'integer',
            'assigned_to' => 'integer',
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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
