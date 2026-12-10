<?php

namespace App\AI\Data;

final readonly class ChatResult
{
    public function __construct(public string $text, public int $inputTokens, public int $outputTokens, public int $latencyMs, public array $metadata = []) {}
}
