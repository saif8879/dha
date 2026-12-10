<?php

namespace Tests\Unit;

use App\Services\AI\Video\MarketingVideoPromptComposer;
use PHPUnit\Framework\TestCase;

class MarketingVideoPromptComposerTest extends TestCase
{
    public function test_it_turns_a_short_brief_into_a_product_led_marketing_storyboard(): void
    {
        $prompt = (new MarketingVideoPromptComposer)->compose(
            businessName: 'Acme Foods',
            creativeBrief: 'Show our mango drink on a summer afternoon',
            duration: 10,
            aspectRatio: '9:16',
            resolution: '1080p',
            businessContext: ['active_products_services' => [['name' => 'Mango Drink']]],
            style: [
                'style' => 'premium showcase',
                'style_directive' => 'Warm tactile campaign styling.',
                'cinematography_profile' => 'commercial macro',
                'cinematography_directive' => 'Controlled product close-ups.',
            ],
            inputMode: 'standard',
            referenceIds: ['product-asset'],
            generateAudio: true,
            hasSourceImage: true,
            safetyInstruction: 'Keep the result safe.',
        );

        $this->assertStringContainsString('0.0-2s HOOK', $prompt);
        $this->assertStringContainsString('2-8s PRODUCT STORY', $prompt);
        $this->assertStringContainsString('8-10s BRAND END FRAME', $prompt);
        $this->assertStringContainsString('PRODUCT CONTINUITY IS NON-NEGOTIABLE', $prompt);
        $this->assertStringContainsString('canonical product appearance', $prompt);
        $this->assertStringContainsString('synchronized commercial audio', $prompt);
        $this->assertStringContainsString('exact supplied logo overlay', $prompt);
        $this->assertStringContainsString('not a generic cinematic montage', $prompt);
    }
}
