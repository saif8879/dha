<?php

namespace Tests\Unit;

use App\Services\AI\ContentSafetyService;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ContentSafetyServiceTest extends TestCase
{
    public function test_safe_marketing_prompt_is_allowed(): void
    {
        app(ContentSafetyService::class)->assertMediaPrompt('Create a premium family-friendly campaign for a local bakery.', 'image');
        $this->assertTrue(true);
    }

    public function test_sensitive_media_prompt_is_rejected_before_credit_usage(): void
    {
        try {
            app(ContentSafetyService::class)->assertMediaPrompt('Create graphic gore and beheading footage for an advertisement.', 'video');
            $this->fail('Sensitive prompt was not rejected.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('No credits were charged', $exception->getMessage());
        }
    }

    public function test_abusive_ai_reply_is_replaced_with_calm_response(): void
    {
        $reply = app(ContentSafetyService::class)->safeWhatsAppReply('Fuck you. Go away.', 'Tu pagal hai kya?');
        $this->assertStringNotContainsStringIgnoringCase('fuck', $reply);
        $this->assertStringContainsString('help', strtolower($reply));
    }

    public function test_normal_whatsapp_reply_is_preserved(): void
    {
        $reply = 'Ji, hum aapko pricing aur availability share kar sakte hain.';
        $this->assertSame($reply, app(ContentSafetyService::class)->safeWhatsAppReply($reply));
    }

    public function test_whatsapp_image_instruction_requires_context_and_positive_safety_refusal(): void
    {
        $instruction = app(ContentSafetyService::class)->whatsAppImageInstruction();
        $this->assertStringContainsString('same conversation', $instruction);
        $this->assertStringContainsString('Never claim that an attached image is missing', $instruction);
        $this->assertStringContainsString('lawful, authorized, business-relevant alternative', $instruction);
    }
}
