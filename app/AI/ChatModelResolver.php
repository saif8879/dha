<?php

namespace App\AI;

use App\Models\AiModel;
use App\Models\BusinessAiSetting;

/**
 * Picks the chat model Dhanode uses for a business. The business admin does not choose it ("Chosen for you by
 * Dhanode"), so the order is: the platform default named by AI_DEFAULT_CHAT_MODEL, then the model stored for the
 * business, then Gemini, then the oldest active model. A model whose provider has no key is only returned when no
 * configured one exists, so callers keep their own "provider not configured" handling.
 */
class ChatModelResolver
{
    public function __construct(private AiProviderManager $providers) {}

    public function resolve(?int $preferredId = null, bool $requireVision = false): ?AiModel
    {
        $models = AiModel::with('provider')->where('model_type', 'chat')->where('is_active', true)
            ->whereHas('provider', fn ($q) => $q->where('is_active', true))
            ->when($requireVision, fn ($q) => $q->where('supports_vision', true))
            ->orderBy('id')->get();
        $default = trim((string) config('services.ai.default_chat_model'));
        $ordered = collect()
            ->merge($default !== '' ? $models->where('code', $default) : [])
            ->merge($preferredId ? $models->where('id', $preferredId) : [])
            ->merge($models->filter(fn (AiModel $m) => $m->provider->code === 'gemini'))
            ->merge($models)
            ->unique('id')->values();

        return $ordered->first(fn (AiModel $m) => $this->providers->configured($m->provider->code)) ?? $ordered->first();
    }

    /** The model for a business, honouring the branch's stored choice over the business-wide one. */
    public function forBusiness(int $businessId, ?int $branchId = null, bool $requireVision = false): ?AiModel
    {
        $preferred = BusinessAiSetting::where('business_id', $businessId)
            ->where(fn ($q) => $q->where('branch_id', $branchId)->orWhereNull('branch_id'))
            ->orderByRaw('branch_id IS NULL')->value('chat_model_id');

        return $this->resolve($preferred ? (int) $preferred : null, $requireVision);
    }

    /** The code of the platform default, or null when none is set. Shown on the AI Settings page. */
    public static function defaultCode(): ?string
    {
        $code = trim((string) config('services.ai.default_chat_model'));

        return $code === '' ? null : $code;
    }
}
