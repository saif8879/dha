<?php

namespace App\Services\Platform;

use App\Models\AiModel;
use App\Services\AI\Video\VideoProviderManager;
use App\Services\Voice\ObdGateway;

/** Which modules can really be used on this server. The website and the business menu both read this, so they say the same. */
class FeatureReadiness
{
    private ?bool $video = null;

    public function __construct(private readonly ObdGateway $voice, private readonly VideoProviderManager $videos) {}

    public function voice(): bool
    {
        return $this->voice->ready();
    }

    /** AI Video Generator and Motion Studio use the same models. */
    public function video(): bool
    {
        return $this->video ??= AiModel::with('provider')->where('model_type', 'video')->where('is_active', true)
            ->whereHas('provider', fn ($query) => $query->where('code', 'apimart')->where('is_active', true))->get()
            ->contains(fn (AiModel $model) => $this->videos->configured($model));
    }
}
