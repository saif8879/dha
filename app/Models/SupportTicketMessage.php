<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SupportTicketMessage extends Model
{
    use HasFactory;

    protected $table = 'support_ticket_messages';

    public $timestamps = false;

    protected $fillable = [
        'ticket_id',
        'sender_user_id',
        'message',
        'is_internal',
    ];

    protected function casts(): array
    {
        return [
            'ticket_id' => 'integer',
            'sender_user_id' => 'integer',
        ];
    }
}
