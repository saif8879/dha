<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MarketingVideoPayloadTest extends TestCase
{
    #[Test]
    public function veo_image_payload_uses_predict_long_running_wire_format(): void
    {
        $service = file_get_contents(app_path('Services/AI/MarketingVideoService.php'));
        $this->assertStringContainsString("'bytesBase64Encoded' => base64_encode(\$bytes)", $service);
        $this->assertStringContainsString("'sampleCount' => 1", $service);
        $this->assertStringNotContainsString("'inlineData'", $service);
        $this->assertStringNotContainsString("'numberOfVideos'", $service);
    }

    #[Test]
    public function generation_passes_the_entered_prompt_without_automatic_enhancement(): void
    {
        $service = file_get_contents(app_path('Services/AI/MarketingVideoService.php'));

        $this->assertStringContainsString('$prompt = $originalPrompt;', $service);
        $this->assertStringContainsString("'enhancer_version' => 'prompt_passthrough_v1'", $service);
        $this->assertStringNotContainsString('$this->promptComposer->compose(', $service);
    }

    #[Test]
    public function video_generation_interfaces_do_not_offer_prompt_enhancement(): void
    {
        $web = file_get_contents(resource_path('views/admin/ai-content/video-generation.blade.php'));
        $mobile = file_get_contents(base_path('dhanode_app/lib/features/ai_studio/presentation/screens/ai_video_generator_screen.dart'));

        $this->assertStringNotContainsString('enhanceVideo', $web);
        $this->assertStringNotContainsString('Enhance Prompt', $web);
        $this->assertStringNotContainsString('_enhancePrompt', $mobile);
        $this->assertStringNotContainsString('Enhance with AI', $mobile);
    }

    #[Test]
    public function generated_video_details_expose_prompt_copy_and_lifecycle_timestamps(): void
    {
        $service = file_get_contents(app_path('Services/AI/MarketingVideoService.php'));
        $mobile = file_get_contents(base_path('dhanode_app/lib/features/ai_studio/presentation/screens/generated_videos_screen.dart'));

        $this->assertStringContainsString("'queued_at' =>", $service);
        $this->assertStringContainsString("'started_at' =>", $service);
        $this->assertStringContainsString("'completed_at' =>", $service);
        $this->assertStringContainsString("whereNull('started_at')", $service);
        $this->assertStringContainsString("tooltip: 'Copy prompt'", $mobile);
        $this->assertStringContainsString("'Request queued'", $mobile);
        $this->assertStringContainsString("'Generation started'", $mobile);
        $this->assertStringContainsString("'Completed'", $mobile);
    }

    #[Test]
    public function video_render_settings_use_a_responsive_non_overlapping_layout(): void
    {
        $mobile = file_get_contents(base_path('dhanode_app/lib/features/ai_studio/presentation/screens/ai_video_generator_screen.dart'));

        $this->assertStringContainsString('constraints.maxWidth < 520', $mobile);
        $this->assertStringContainsString('isExpanded: true', $mobile);
        $this->assertStringContainsString('TextOverflow.ellipsis', $mobile);
    }
}
