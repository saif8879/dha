<?php

namespace App\AI\Contracts;

use App\AI\Data\ChatRequest;
use App\AI\Data\ChatResult;

interface AiProvider
{
    public function chat(ChatRequest $request): ChatResult;
}
