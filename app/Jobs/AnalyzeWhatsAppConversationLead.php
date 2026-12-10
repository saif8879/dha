<?php

namespace App\Jobs;

use App\Services\WhatsApp\ConversationLeadAnalyzer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class AnalyzeWhatsAppConversationLead implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $uniqueFor = 30;

    public function __construct(public readonly int $conversationId) {}

    public function uniqueId(): string
    {
        return 'whatsapp-lead-'.$this->conversationId;
    }

    public function handle(ConversationLeadAnalyzer $analyzer): void
    {
        $analyzer->analyze($this->conversationId);
    }
}
