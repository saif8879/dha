<?php

namespace App\Jobs;

use App\Models\AiGeneration;
use App\Models\WhatsappConversation;
use App\Services\WhatsApp\ConversationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class GenerateWhatsAppConceptSample implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 300;
    public int $uniqueFor = 900;

    public function __construct(public readonly int $conversationId, public readonly int $replyGenerationId) {}

    public function uniqueId(): string
    {
        return $this->conversationId.'-'.$this->replyGenerationId;
    }

    public function backoff(): array
    {
        return [15, 45, 120];
    }

    public function handle(ConversationService $conversations): void
    {
        $conversation = WhatsappConversation::findOrFail($this->conversationId);
        $generation = AiGeneration::findOrFail($this->replyGenerationId);
        $conversations->sendConceptSample($conversation, $generation);
    }

    public function failed(?Throwable $error): void
    {
        Log::error('WhatsApp concept sample job exhausted retries', [
            'conversation_id' => $this->conversationId,
            'reply_generation_id' => $this->replyGenerationId,
            'error' => $error?->getMessage(),
        ]);
    }
}
