<?php

namespace App\Services\Voice;

use App\AI\AiProviderManager;
use App\AI\ChatModelResolver;
use App\AI\Data\ChatRequest;
use App\Models\AiGeneration;
use App\Models\AiModel;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * The chat model behind AI Calling: the one ChatModelResolver picks for the business (platform default first).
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
        $model = app(ChatModelResolver::class)->forBusiness($businessId, $branchId);
        if (! $model || ! $this->providers->configured($model->provider->code)) {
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
        $result = null;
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
            // The start of the answer is kept (redacted view only) so support can see why it was unusable.
            $generation->update(['status' => 'failed', 'error_code' => class_basename($error), 'response_metadata' => ['message' => Str::limit($error->getMessage(), 500),
                'answer_start' => $result ? Str::limit($result->text, 300) : null, 'input_tokens' => $result?->inputTokens, 'output_tokens' => $result?->outputTokens]]);
            throw new RuntimeException('The AI could not complete this request just now. Please try again.', 0, $error);
        }
        $generation->update(['input_tokens' => $result->inputTokens, 'output_tokens' => $result->outputTokens, 'credits_charged' => 0,
            'provider_cost_minor' => (int) ceil(($result->inputTokens * (int) $model->input_cost_units + $result->outputTokens * (int) $model->output_cost_units) / 1000000),
            'status' => 'completed', 'latency_ms' => $result->latencyMs, 'response_metadata' => $result->metadata]);

        return ['data' => $data, 'generation' => $generation];
    }
}
