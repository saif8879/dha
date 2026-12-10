<?php

namespace Tests\Unit;

use App\Models\Business;
use App\Models\BusinessAiSetting;
use App\Services\AI\BusinessPromptBuilder;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

class BusinessPromptBuilderTest extends TestCase
{
    public function test_hinglish_customer_message_requires_roman_script_hinglish_reply(): void
    {
        $prompt = (app(BusinessPromptBuilder::class))->build(
            new Business(['name' => 'Dhanode']),
            null,
            new BusinessAiSetting(['system_instructions' => 'Help customers.']),
            new Collection(),
            'Muze price kya hai batao',
        );

        $this->assertStringContainsString('LANGUAGE MODE: HINGLISH', $prompt);
        $this->assertStringContainsString('Roman/Latin script', $prompt);
        $this->assertStringContainsString('Do not translate the reply into Hindi/Devanagari', $prompt);
    }

    public function test_devanagari_customer_message_preserves_devanagari_mode(): void
    {
        $prompt = (app(BusinessPromptBuilder::class))->build(
            new Business(['name' => 'Dhanode']),
            null,
            new BusinessAiSetting(),
            new Collection(),
            'मुझे कीमत बताइए',
        );

        $this->assertStringContainsString('same Hindi/Devanagari style', $prompt);
        $this->assertStringNotContainsString('LANGUAGE MODE: HINGLISH', $prompt);
    }
}
