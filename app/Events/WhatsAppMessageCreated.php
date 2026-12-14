<?php

namespace App\Events;

use App\Models\WhatsappMessage;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WhatsAppMessageCreated implements ShouldBroadcastNow, ShouldRescue
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public readonly WhatsappMessage $message) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('whatsapp.conversation.'.$this->message->conversation->public_id)];
    }

    public function broadcastAs(): string
    {
        return 'whatsapp.message.created';
    }

    public function broadcastWith(): array
    {
        return ['message' => [
            'public_id' => $this->message->public_id,
            'direction' => $this->message->direction,
            'sender_type' => $this->message->sender_type,
            'message_type' => $this->message->message_type,
            'text_body' => $this->message->text_body,
            'media_url' => $this->message->media_url,
            'status' => $this->message->status,
            'sent_at' => $this->message->sent_at?->toISOString(),
            'created_at' => $this->message->created_at?->toISOString(),
        ]];
    }
}
