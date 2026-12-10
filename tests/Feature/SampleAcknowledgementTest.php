<?php

namespace Tests\Feature;

use App\Services\AI\ConversationAiService;
use Tests\TestCase;

class SampleAcknowledgementTest extends TestCase
{
    public function test_acknowledgment_is_contextual_without_unconfirmed_promises(): void
    {
        $prompt = ConversationAiService::sampleAcknowledgementInstruction();
        foreach (['latest inbound message', 'preceding conversation', 'Hindi or Hinglish', 'forwarding this request/concern to our team', 'Do not promise a delivery time', 'details already provided', 'do not announce that replies are paused'] as $rule) {
            $this->assertStringContainsString($rule, $prompt);
        }
    }
}
