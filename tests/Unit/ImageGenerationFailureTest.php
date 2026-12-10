<?php

namespace Tests\Unit;

use App\Support\ImageGenerationFailure;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use GuzzleHttp\Psr7\Response as PsrResponse;
use PHPUnit\Framework\TestCase;

class ImageGenerationFailureTest extends TestCase
{
    public function test_confirmed_policy_block_has_actionable_message(): void
    {
        $error = new RequestException(new Response(new PsrResponse(400, [], json_encode(['error' => ['code' => 'content_policy_violation']]))));
        $result = ImageGenerationFailure::describe($error);
        $this->assertSame('IMAGE_CONTENT_BLOCKED', $result['code']);
        $this->assertStringContainsString('edit your prompt', $result['message']);
    }

    public function test_generic_failures_and_negative_prompt_text_are_not_policy_blocks(): void
    {
        $result = ImageGenerationFailure::describe(new \RuntimeException('No nudity, no violence. Provider unavailable.'));
        $this->assertSame('IMAGE_GENERATION_FAILED', $result['code']);
        $this->assertStringNotContainsString('safety', $result['message']);
    }
}
