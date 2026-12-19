<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Illuminate\Foundation\Events\Dispatchable;

/** Something changed in a business's AI Calling: a batch moved on or a call report arrived. The page refreshes. */
class VoiceCallingUpdated implements ShouldBroadcastNow, ShouldRescue
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(public readonly string $businessPublicId, public readonly array $payload) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('voice.business.'.$this->businessPublicId)];
    }

    public function broadcastAs(): string
    {
        return 'voice.calling.updated';
    }

    public function broadcastWith(): array
    {
        return $this->payload + ['at' => now()->toISOString()];
    }
}
