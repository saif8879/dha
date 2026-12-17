<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Illuminate\Foundation\Events\Dispatchable;

/** Tells open inbox screens that a conversation or comment changed; they reload it from the API (no message text is broadcast). */
class SocialInboxUpdated implements ShouldBroadcastNow, ShouldRescue
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(public readonly string $businessPublicId, public readonly string $kind, public readonly string $id) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('social.business.'.$this->businessPublicId)];
    }

    public function broadcastAs(): string
    {
        return 'social.inbox.updated';
    }

    public function broadcastWith(): array
    {
        return ['kind' => $this->kind, 'id' => $this->id];
    }
}
