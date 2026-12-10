<?php

namespace Tests\Feature;

use App\Services\AI\MarketingImageQuality;
use App\Services\AI\MarketingImageService;
use Tests\TestCase;

class MarketingImageQualityTest extends TestCase
{
    public function test_training_contacts_use_only_explicit_values(): void
    {
        $contacts = \App\Services\AI\MarketingBrandingContext::trainingContacts('Email: Sales@acme.in Website: https://acme.in/contact.');
        $this->assertSame('Sales@acme.in', $contacts['email']);
        $this->assertSame('https://acme.in/contact', $contacts['website']);
        $this->assertSame(['email' => 'hello@acme.in'], \App\Services\AI\MarketingBrandingContext::trainingContacts('hello@acme.in'));
        $this->assertSame([], \App\Services\AI\MarketingBrandingContext::trainingContacts('Personal Touch. Call 9876543210.'));
        $this->assertSame(['website' => 'www.acme.in'], \App\Services\AI\MarketingBrandingContext::trainingContacts('Visit www.acme.in.'));
    }

    public function test_wardrobe_changes_preserve_identity_and_explicit_outfits(): void
    {
        $rules = MarketingImageQuality::wardrobeInstruction('sage linen smart-casual outfit');
        foreach (['face and recognizable identity only', 'not as a clothing template', 'same facial geometry', 'sage linen', 'explicitly specified by the user takes priority', 'Do not simply recolour'] as $expected) {
            $this->assertStringContainsString($expected, $rules);
        }
    }

    public function test_quality_rules_cover_exact_copy_script_readability_and_reference_identity(): void
    {
        $rules = MarketingImageQuality::instruction();
        foreach (['phone numbers', 'Hindi matras', 'anti-aliased', 'safe margins', 'reference identity', 'facial reshaping', 'no text is requested', 'ENGRAVED PORTRAITS', '6 percent safe margin', 'pseudo-letters', 'one large hero product'] as $requirement) {
            $this->assertStringContainsString($requirement, $rules);
        }
    }

    public function test_prompt_enhancer_receives_the_same_quality_rules(): void
    {
        $service = (new \ReflectionClass(MarketingImageService::class))->newInstanceWithoutConstructor();
        $method = new \ReflectionMethod(MarketingImageService::class, 'creativeDirectorInstructions');
        $this->assertStringContainsString(MarketingImageQuality::instruction(), $method->invoke($service));
    }
}
