<?php

namespace Tests\Unit;

use App\Events\WhatsAppMessageCreated;
use App\Models\WhatsappConversation;
use App\Models\WhatsappMessage;
use PHPUnit\Framework\TestCase;

class WhatsAppMessageCreatedTest extends TestCase
{
    public function test_it_broadcasts_a_safe_message_payload_to_the_private_conversation_channel(): void
    {
        $conversation = new WhatsappConversation(['public_id' => '01REALTIMECHAT']);
        $message = new WhatsappMessage([
            'public_id' => '01REALTIMEMESSAGE', 'direction' => 'inbound',
            'sender_type' => 'customer', 'message_type' => 'image',
            'text_body' => 'Receipt', 'media_url' => 'https://example.test/media.enc',
            'status' => 'received',
        ]);
        $message->setRelation('conversation', $conversation);
        $event = new WhatsAppMessageCreated($message);

        $this->assertSame('private-whatsapp.conversation.01REALTIMECHAT', $event->broadcastOn()[0]->name);
        $this->assertSame('whatsapp.message.created', $event->broadcastAs());
        $this->assertSame('01REALTIMEMESSAGE', $event->broadcastWith()['message']['public_id']);
        $this->assertArrayNotHasKey('provider_payload', $event->broadcastWith()['message']);
    }
}
