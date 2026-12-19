<?php

namespace Tests\Unit;

use App\Models\AiGeneration;
use App\Models\Business;
use App\Models\BusinessAiSetting;
use App\Models\WhatsappConversation;
use App\Services\AI\BusinessPromptBuilder;
use App\Services\AI\ConversationAiService;
use App\Services\AI\ContentSafetyService;
use App\Services\WhatsApp\ConversationLeadAnalyzer;
use App\Services\WhatsApp\ConversationService;
use App\Services\WhatsApp\EvolutionApiGateway;
use Illuminate\Support\Collection;
use Mockery;
use Tests\TestCase;

class WhatsAppSamplePolicyTest extends TestCase
{
    public function test_business_prompt_forbids_auto_generated_whatsapp_images(): void
    {
        $business = new Business(['name' => 'Demo Business']);
        $settings = new BusinessAiSetting(['system_instructions' => 'Answer customer enquiries.']);
        $prompt = app(BusinessPromptBuilder::class)->build(
            $business, null, $settings, new Collection(), 'sample image bhejo'
        );

        $this->assertStringContainsString('Never generate, promise, attach, or share an image', $prompt);
        $this->assertStringNotContainsString('[[GENERATE_CONCEPT_SAMPLE]]', $prompt);
    }

    public function test_legacy_concept_sample_entry_point_never_sends_media(): void
    {
        $service = new ConversationService(
            Mockery::mock(ConversationAiService::class),
            Mockery::mock(EvolutionApiGateway::class),
            Mockery::mock(\App\Services\WhatsApp\MetaCloudApiGateway::class),
            Mockery::mock(ConversationLeadAnalyzer::class),
            app(ContentSafetyService::class),
        );

        $this->assertNull($service->sendConceptSample(new WhatsappConversation(), new AiGeneration()));
    }
}
