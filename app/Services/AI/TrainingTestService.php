<?php

namespace App\Services\AI;

use App\AI\AiProviderManager;
use App\AI\Data\ChatRequest;
use App\Models\AiGeneration;
use App\Models\AiModel;
use App\Models\Branch;
use App\Models\Business;
use App\Models\BusinessAiSetting;
use App\Models\BusinessTrainingAnswer;
use App\Models\BusinessTrainingSession;
use App\Models\KnowledgeChunk;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Lets the team ask the AI a customer question before training goes live. It answers from the saved
 * training answers (also the ones not live yet) and approved knowledge, with the same instructions
 * as the WhatsApp assistant. Nothing is sent to a customer and no credits are charged.
 */
class TrainingTestService
{
    public function __construct(
        private readonly AiProviderManager $providers,
        private readonly KnowledgeRetriever $knowledge,
        private readonly BusinessPromptBuilder $prompts,
        private readonly ContentSafetyService $safety,
    ) {}

    /** @return array{reply: string, sources: list<string>} */
    public function ask(BusinessTrainingSession $session, User $user, string $message): array
    {
        $session->loadMissing(['business', 'branch']);
        $chunks = $this->draftAnswers($session, $message)
            ->concat($this->knowledge->search($session->business_id, $session->branch_id, $message)
                ->reject(fn ($chunk) => data_get($chunk->metadata, 'source') === 'training'))
            ->sortByDesc('relevance_score')->take(6)->values();
        $answer = $this->answer($session->business, $session->branch, $user, $this->settings($session->business_id, $session->branch_id), $chunks, $message, 'training_test', ['training_session_id' => $session->public_id]);
        $session->update(['tested_by' => $user->id, 'last_tested_at' => now()]);

        return $answer;
    }

    /**
     * Prompt Studio: how the assistant would answer with these instructions and the live knowledge.
     * The instructions are not saved.
     *
     * @return array{reply: string, sources: list<string>}
     */
    public function askWithInstructions(Business $business, ?Branch $branch, User $user, string $instructions, string $message): array
    {
        $settings = $this->settings($business->id, $branch?->id)->replicate();
        $settings->system_instructions = $instructions;

        return $this->answer($business, $branch, $user, $settings, $this->knowledge->search($business->id, $branch?->id, $message), $message, 'prompt_test', []);
    }

    private function settings(int $businessId, ?int $branchId): BusinessAiSetting
    {
        return BusinessAiSetting::where('business_id', $businessId)
            ->where(fn ($q) => $q->where('branch_id', $branchId)->orWhereNull('branch_id'))
            ->orderByRaw('branch_id IS NULL')->first()
            ?: new BusinessAiSetting(['business_id' => $businessId, 'temperature' => 0.3, 'max_output_tokens' => 1000]);
    }

    /** @return array{reply: string, sources: list<string>} */
    private function answer(Business $business, ?Branch $branch, User $user, BusinessAiSetting $settings, Collection $chunks, string $message, string $type, array $metadata): array
    {
        $model = $settings->chat_model_id ? $settings->chatModel()->with('provider')->first() : null;
        $model ??= AiModel::with('provider')->where('model_type', 'chat')->where('is_active', true)
            ->whereHas('provider', fn ($q) => $q->where('code', 'gemini'))->first()
            ?: AiModel::with('provider')->where('model_type', 'chat')->where('is_active', true)->firstOrFail();

        $prompt = $this->prompts->build($business, $branch, $settings, $chunks, $message);
        $messages = [['role' => 'user', 'content' => $message]];
        $generation = AiGeneration::create(['public_id' => (string) Str::ulid(), 'business_id' => $business->id,
            'branch_id' => $branch?->id, 'user_id' => $user->id, 'provider_id' => $model->provider_id, 'model_id' => $model->id,
            'generation_type' => $type, 'prompt_hash' => hash('sha256', $prompt.$message), 'status' => 'processing',
            'currency' => 'INR', 'request_metadata' => $metadata + ['prompt' => $prompt, 'messages' => $messages]]);
        try {
            if (! $this->providers->configured($model->provider->code)) {
                throw new RuntimeException("AI provider {$model->provider->name} is not configured.");
            }
            $result = $this->providers->driver($model->provider->code)->chat(new ChatRequest($model->code, $prompt, $messages,
                (float) $settings->temperature, (int) ($settings->max_output_tokens ?: 1000)));
        } catch (\Throwable $error) {
            report($error);
            $generation->update(['status' => 'failed', 'error_code' => class_basename($error), 'response_metadata' => ['message' => $error->getMessage()]]);
            throw ValidationException::withMessages(['message' => ['The AI could not answer just now. Please try again in a minute.']]);
        }
        $generation->update(['input_tokens' => $result->inputTokens, 'output_tokens' => $result->outputTokens,
            'provider_cost_minor' => (int) ceil(($result->inputTokens * (int) $model->input_cost_units + $result->outputTokens * (int) $model->output_cost_units) / 1000000),
            'credits_charged' => 0, 'status' => 'completed', 'latency_ms' => $result->latencyMs, 'response_metadata' => $result->metadata]);

        return ['reply' => $this->safety->safeWhatsAppReply($result->text, $message), 'sources' => $chunks->pluck('source_label')->filter()->unique()->values()->all()];
    }

    private function draftAnswers(BusinessTrainingSession $session, string $message): Collection
    {
        $terms = KnowledgeRetriever::terms($message);

        return BusinessTrainingAnswer::with('question')->where('training_session_id', $session->id)->get()
            ->filter(fn ($answer) => $answer->question && TrainingService::isSubstantiveAnswer($answer->answer_text, $answer->answer_json))
            ->map(function ($answer) use ($terms) {
                $chunk = new KnowledgeChunk(['content' => TrainingService::knowledgeText($answer)]);
                $chunk->relevance_score = KnowledgeRetriever::score($chunk->content, $terms);
                $chunk->source_label = 'Training answer: '.Str::limit($answer->question->question, 90);

                return $chunk;
            })->filter(fn ($chunk) => $chunk->relevance_score > 0)->values()->toBase();
    }
}
