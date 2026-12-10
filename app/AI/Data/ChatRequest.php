<?php

namespace App\AI\Data;

final readonly class ChatRequest
{
    public function __construct(public string $model, public string $systemPrompt, public array $messages, public float $temperature = 0.3, public int $maxTokens = 800) {}
}
