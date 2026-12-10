<?php

namespace Tests\Unit;

use App\Services\AI\PromptEnhancementService;
use Tests\TestCase;

class PromptEnhancementServiceTest extends TestCase
{
    public function test_slash_style_aliases_are_normalized(): void
    {
        $service = app(PromptEnhancementService::class);

        $this->assertSame('ugc', $service->normalizeStyle('\\ugc'));
        $this->assertSame('exploded view', $service->normalizeStyle('/explodeview'));
        $this->assertSame('3D billboard', $service->normalizeStyle('\\3dbillboarddesign'));
    }

    public function test_auto_style_rotates_typography_and_avoids_product_only_styles_for_services(): void
    {
        $service = app(PromptEnhancementService::class);
        $first = $service->styleContext('auto', 1, 'consulting and software services');
        $second = $service->styleContext('auto', 2, 'consulting and software services');

        $this->assertNotSame($first['typography_profile'], $second['typography_profile']);
        $this->assertNotSame($first['cinematography_profile'], $second['cinematography_profile']);
        $this->assertStringContainsString('direction', strtolower($first['cinematography_directive']));
        $this->assertNotContains($first['style'], ['exploded view', 'retail display', 'giant product']);
        $this->assertNotContains($second['style'], ['exploded view', 'retail display', 'giant product']);
    }

    public function test_analysis_locks_exact_text_colour_numbers_and_ratio(): void
    {
        $analysis = app(PromptEnhancementService::class)->analyze(
            'Show a white phone with "SALE 20%" in the left hand at 9:16.',
            'image'
        );

        $this->assertContains('white', $analysis['locked_elements']);
        $this->assertContains('SALE 20%', $analysis['locked_elements']);
        $this->assertContains('20%', $analysis['locked_elements']);
        $this->assertContains('9:16', $analysis['locked_elements']);
        $this->assertSame('English-or-Hinglish', $analysis['detected_language']);
    }

    public function test_structured_image_output_is_parsed_with_lineage_and_quality_scores(): void
    {
        $service = app(PromptEnhancementService::class);
        $analysis = $service->analyze('A black bottle with "NOVA"', 'image');
        $raw = json_encode([
            'type' => 'image',
            'intent_summary' => 'Premium black bottle campaign',
            'enhanced_prompt' => 'A black premium bottle with the exact visible text "NOVA", realistic contact shadow and editorial composition.',
            'negative_prompt' => 'warped bottle, misspelled text',
            'quality_checks' => ['intent_preserved' => true],
        ]);

        $result = $service->parse($raw, $analysis, 'image', $service->styleContext('ugc', 1));

        $this->assertSame('ugc', $result['style']);
        $this->assertFalse($result['repair_required']);
        $this->assertSame(100, $result['constraint_fidelity_score']);
        $this->assertSame('image_enhancer_v1', $result['enhancer_version']);
    }

    public function test_video_without_temporal_flow_requires_one_repair(): void
    {
        $service = app(PromptEnhancementService::class);
        $analysis = $service->analyze('A red car on a mountain road', 'video');
        $result = $service->parse('A red car on a mountain road at sunrise.', $analysis, 'video');

        $this->assertTrue($result['repair_required']);
    }
    public function test_detail_score_uses_all_professional_dimensions(): void
    {
        $analysis = app(PromptEnhancementService::class)->analyze(
            'Show a black product in a studio with cinematic composition, soft lighting, an 85mm camera lens, glass texture, negative space and realistic shadows.',
            'image'
        );

        $this->assertGreaterThanOrEqual(71, $analysis['detail_score']);
        $this->assertSame('light', $analysis['enhancement_strength']);
    }
    public function test_image_enhancer_keeps_platform_brand_invisible_and_locks_selected_style(): void
    {
        $service = app(PromptEnhancementService::class);
        $instruction = $service->imageSystemInstruction();
        $style = $service->styleContext('/newspaper', 7, 'custom engraving service');

        $this->assertStringNotContainsString('Dhanode', $instruction);
        $this->assertStringContainsString('platform is invisible', $instruction);
        $this->assertStringContainsString('selected campaign style is locked', $instruction);
        $this->assertStringContainsString('feature-film-calibre', $instruction);
        $this->assertStringContainsString('prestige commercial film', app(PromptEnhancementService::class)->videoSystemInstruction());
        $this->assertSame('newspaper', $style['style']);
        $this->assertStringContainsString('newspaper', strtolower($style['style_directive']));
    }}
