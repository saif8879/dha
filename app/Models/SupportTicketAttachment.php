<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SupportTicketAttachment extends Model
{
    use HasFactory;

    protected $table = 'support_ticket_attachments';

    public $timestamps = false;

    protected $fillable = [
        'ticket_message_id',
        'file_path',
        'original_name',
        'mime_type',
        'file_size',
    ];

    protected function casts(): array
    {
        return [
            'ticket_message_id' => 'integer',
            'file_size' => 'integer',
        ];
    }
}
