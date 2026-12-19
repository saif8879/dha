<?php

namespace App\Services\AI;

use App\AI\AiProviderManager;
use App\AI\ChatModelResolver;
use App\AI\Data\ChatRequest;
use App\Models\AiGeneration;
use App\Models\AiGenerationContent;
use App\Models\AiModel;
use App\Models\BusinessAiSetting;
use App\Models\WhatsappConversation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ConversationAiService
{
    public function __construct(private AiProviderManager $providers, private KnowledgeRetriever $knowledge, private BusinessPromptBuilder $prompts, private ContentSafetyService $safety, private DocumentTextExtractor $documents) {}

    public function generate(WhatsappConversation $conversation, ?int $userId = null, bool $sampleAcknowledgement = false): AiGeneration
    {
        $conversation->load(['business', 'branch', 'messages' => fn ($q) => $q->latest('id')->limit(20)]);
        $settings = BusinessAiSetting::query()->where('business_id', $conversation->business_id)->where(fn ($q) => $q->where('branch_id', $conversation->branch_id)->orWhereNull('branch_id'))->orderByRaw('branch_id IS NULL')->firstOrFail();
        $resolver = app(ChatModelResolver::class);
        $model = $resolver->resolve($settings->chat_model_id ? (int) $settings->chat_model_id : null)
            ?? throw new RuntimeException('No AI chat model is available for WhatsApp replies.');
        $latestImageId = $conversation->messages->where('direction', 'inbound')->where('message_type', 'image')->max('id');
        $latestDocumentId = $conversation->messages->where('direction', 'inbound')->where('message_type', 'document')->max('id');
        $hasImage = $latestImageId !== null;
        if ($hasImage && ! $model->supports_vision) {
            $model = AiModel::with('provider')->where('provider_id', $model->provider_id)->where('is_active', true)->where('model_type', 'chat')->where('supports_vision', true)->orderBy('id')->first()
                ?? $resolver->resolve(null, true)
                ?? throw new RuntimeException('No configured vision-capable chat model is available for WhatsApp image analysis.');
        }
        if (! $this->providers->configured($model->provider->code)) {
            throw new RuntimeException("AI provider {$model->provider->name} is not configured.");
        }

        $messages = $conversation->messages->sortBy('id')->map(function ($message) use ($latestImageId, $latestDocumentId) {
            $role = $message->direction === 'inbound' ? 'user' : 'assistant';
            $text = trim((string) $message->text_body);
            if ($message->id !== $latestImageId && $message->id !== $latestDocumentId) {
                return $text === '' ? null : ['role' => $role, 'content' => $text];
            }

            $payload = $message->provider_payload ?: [];
            if ($message->id === $latestDocumentId) {
                $path = data_get($payload, '_dhanode_cached_media_path');
                $disk = data_get($payload, '_dhanode_cached_media_disk', 'local');
                $documentText = ($path && Storage::disk($disk)->exists($path))
                    ? $this->documents->extract(Storage::disk($disk)->path($path), data_get($payload, '_dhanode_cached_media_mimetype'), data_get($payload, '_dhanode_cached_media_filename'))
                    : '';
                $context = $documentText !== '' ? "Customer attached a document. Relevant extracted content:\n{$documentText}" : 'The customer attached a document, but no readable text was available.';

                return ['role' => $role, 'content' => trim($text."\n\n".$context)];
            }

            $path = data_get($payload, '_dhanode_cached_media_path');
            if (! $path || ! Storage::disk('local')->exists($path)) {
                return ['role' => $role, 'content' => $text !== '' ? $text : 'The customer attached an image, but its media data is unavailable.'];
            }
            $mime = (string) (data_get($payload, '_dhanode_cached_media_mimetype') ?: 'image/jpeg');

            return ['role' => $role, 'content' => [
                ['type' => 'text', 'text' => $text !== '' ? "Customer image caption: {$text}" : 'The customer attached this image. Analyze it in the context of the preceding conversation and respond to their current intent.'],
                ['type' => 'image', 'mime_type' => $mime, 'data' => base64_encode(Storage::disk('local')->get($path)), 'message_id' => $message->public_id],
            ]];
        })->filter()->values()->all();

        $lastInbound = $conversation->messages->where('direction', 'inbound')->sortByDesc('id')->first();
        $lastUser = trim((string) $lastInbound?->text_body);
        if ($lastUser === '' && in_array($lastInbound?->message_type, ['image', 'document'], true)) {
            $lastUser = 'Customer sent a '.$lastInbound->message_type.' for review in the context of this conversation.';
        }
        $chunks = $this->knowledge->search($conversation->business_id, $conversation->branch_id, $lastUser);
        $prompt = $this->prompts->build($conversation->business, $conversation->branch, $settings, $chunks, $lastUser);
        if ($sampleAcknowledgement) {
            $prompt .= "\n\n".self::sampleAcknowledgementInstruction();
        }
        $auditMessages = collect($messages)->map(function ($message) {
            if (! is_array($message['content'])) {
                return $message;
            }
            $message['content'] = collect($message['content'])->map(fn ($part) => $part['type'] === 'image'
                ? ['type' => 'image', 'mime_type' => $part['mime_type'], 'message_id' => $part['message_id']]
                : $part)->all();

            return $message;
        })->all();
        $generation = AiGeneration::create(['public_id' => (string) Str::ulid(), 'business_id' => $conversation->business_id, 'branch_id' => $conversation->branch_id, 'user_id' => $userId, 'conversation_id' => $conversation->id, 'lead_id' => $conversation->lead_id, 'provider_id' => $model->provider_id, 'model_id' => $model->id, 'generation_type' => 'whatsapp_reply', 'prompt_hash' => hash('sha256', $prompt.json_encode($auditMessages)), 'status' => 'processing', 'request_metadata' => ['knowledge_chunk_ids' => $chunks->pluck('public_id')->all(), 'prompt' => $prompt, 'messages' => $auditMessages, 'image_analysis' => $hasImage, 'document_analysis' => $latestDocumentId !== null]]);
        try {
            $result = $this->providers->driver($model->provider->code)->chat(new ChatRequest($model->code, $prompt, $messages, (float) $settings->temperature, $settings->max_output_tokens));
            $safeText = $this->safety->safeWhatsAppReply($result->text, $lastUser);
            $confidence = round((float) ($chunks->avg('relevance_score') ?? 0), 4);
            $cost = (int) ceil(($result->inputTokens * (int) $model->input_cost_units + $result->outputTokens * (int) $model->output_cost_units) / 1000000);
            DB::transaction(function () use ($generation, $result, $safeText, $confidence, $cost) {
                // Replies are not paid from the credit wallet, so nothing may be recorded as charged.
                $generation->update(['input_tokens' => $result->inputTokens, 'output_tokens' => $result->outputTokens, 'provider_cost_minor' => $cost, 'credits_charged' => 0, 'status' => 'completed', 'latency_ms' => $result->latencyMs, 'confidence_score' => $confidence, 'response_metadata' => $result->metadata]);
                AiGenerationContent::create(['ai_generation_id' => $generation->id, 'content_type' => 'text', 'content' => $safeText, 'is_encrypted' => false, 'is_redacted' => $safeText !== trim($result->text)]);
            });

            return $generation->fresh(['model.provider', 'contents']);
        } catch (\Throwable $e) {
            $generation->update(['status' => 'failed', 'error_code' => class_basename($e), 'response_metadata' => ['message' => $e->getMessage()]]);
            throw $e;
        }
    }
    public static function sampleAcknowledgementInstruction(): string
    {
        return 'SAMPLE REQUEST ACKNOWLEDGMENT: The customer is asking for a sample/reference. Their enquiry has been marked for team review; this does not mean a staff member has already accepted it. Write a short, natural reply relevant to the latest inbound message and preceding conversation. Match the customer language and script (English, Hindi or Hinglish). Acknowledge the specific product, sample or concern only if present in the chat. Say that we are forwarding this request/concern to our team for review. Do not claim a sample is attached, generated, ready or already delivered. Do not promise a delivery time, a call or any other unconfirmed human action. Do not ask for details already provided; ask at most one necessary clarification. Continue helping in this chat; do not announce that replies are paused or that the chat is switching to human mode. Output only the customer-facing message, without internal markers or instructions.';
    }
}
