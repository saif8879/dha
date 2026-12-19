<?php

namespace App\Services\Voice;

use App\AI\AiProviderManager;
use App\AI\Data\ChatRequest;
use App\Models\AiGeneration;
use App\Models\AiModel;
use App\Models\BusinessAiSetting;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * The chat model behind AI Calling: the business's chosen chat model, else the first configured one.
 * Every call is recorded in ai_generations (never charged to the wallet: the provider cost is noted only).
 */
class ObdAi
{
    public function __construct(private readonly AiProviderManager $providers) {}

    public function configured(): bool
    {
        return AiModel::with('provider')->where('model_type', 'chat')->where('is_active', true)->get()
            ->contains(fn (AiModel $model) => $model->provider && $model->provider->is_active && $this->providers->configured($model->provider->code));
    }

    public function model(int $businessId, ?int $branchId): AiModel
    {
        $chosen = BusinessAiSetting::where('business_id', $businessId)
            ->where(fn ($q) => $q->where('branch_id', $branchId)->orWhereNull('branch_id'))->orderByRaw('branch_id IS NULL')->value('chat_model_id');
        $chat = fn () => AiModel::with('provider')->where('model_type', 'chat')->where('is_active', true);
        $candidates = collect([$chosen ? $chat()->whereKey($chosen)->first() : null])
            ->merge($chat()->whereHas('provider', fn ($q) => $q->where('code', 'gemini'))->get())
            ->merge($chat()->orderBy('id')->get())->filter();
        $model = $candidates->first(fn (AiModel $model) => $model->provider && $this->providers->configured($model->provider->code));
        if (! $model) {
            throw new RuntimeException('No AI chat provider is configured for this workspace.');
        }

        return $model;
    }

    /**
     * Asks the model for a JSON object and returns it decoded.
     *
     * @return array{data: array, generation: AiGeneration}
     */
    public function json(int $businessId, ?int $branchId, ?int $userId, string $type, string $system, string $user, int $maxTokens = 900, float $temperature = 0.4, array $metadata = []): array
    {
        $model = $this->model($businessId, $branchId);
        $generation = AiGeneration::create(['public_id' => (string) Str::ulid(), 'business_id' => $businessId, 'branch_id' => $branchId,
            'user_id' => $userId, 'provider_id' => $model->provider_id, 'model_id' => $model->id, 'generation_type' => $type,
            'prompt_hash' => hash('sha256', $system.$user), 'status' => 'processing', 'currency' => 'INR',
            'request_metadata' => $metadata + ['characters' => mb_strlen($user)]]);
        try {
            $result = $this->providers->driver($model->provider->code)
                ->chat(new ChatRequest($model->code, $system, [['role' => 'user', 'content' => $user]], $temperature, $maxTokens));
            $data = json_decode(trim(preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($result->text))), true);
            if (! is_array($data)) {
                // Some models wrap the object in prose: keep the outermost braces.
                if (preg_match('/\{.*\}/s', $result->text, $match)) {
                    $data = json_decode($match[0], true);
                }
            }
            if (! is_array($data)) {
                throw new RuntimeException('The AI returned no usable JSON.');
            }
        } catch (\Throwable $error) {
            report($error);
            $generation->update(['status' => 'failed', 'error_code' => class_basename($error), 'response_metadata' => ['message' => Str::limit($error->getMessage(), 500)]]);
            throw new RuntimeException('The AI could not complete this request just now. Please try again.', 0, $error);
        }
        $generation->update(['input_tokens' => $result->inputTokens, 'output_tokens' => $result->outputTokens, 'credits_charged' => 0,
            'provider_cost_minor' => (int) ceil(($result->inputTokens * (int) $model->input_cost_units + $result->outputTokens * (int) $model->output_cost_units) / 1000000),
            'status' => 'completed', 'latency_ms' => $result->latencyMs, 'response_metadata' => $result->metadata]);

        return ['data' => $data, 'generation' => $generation];
    }
}
