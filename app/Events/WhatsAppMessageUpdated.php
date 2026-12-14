<?php

namespace App\Events;

use App\Models\WhatsappMessage;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WhatsAppMessageUpdated implements ShouldBroadcastNow, ShouldRescue
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public readonly WhatsappMessage $message) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('whatsapp.conversation.'.$this->message->conversation->public_id)];
    }

    public function broadcastAs(): string
    {
        return 'whatsapp.message.updated';
    }

    public function broadcastWith(): array
    {
        return ['message' => ['public_id' => $this->message->public_id, 'status' => $this->message->status, 'updated_at' => $this->message->updated_at?->toISOString()]];
    }
}
