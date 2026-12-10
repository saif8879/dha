<?php

namespace App\Services\AI\Video;

use App\Models\AiModel;
use RuntimeException;

class VideoProviderManager
{
    public function __construct(private GeminiVideoProviderAdapter $gemini, private SeedanceVideoProviderAdapter $seedance, private MinimaxVideoProviderAdapter $minimax, private ApimartVideoProviderAdapter $apimart) {}

    public function adapter(AiModel $model): VideoProviderAdapter
    {
        foreach ([$this->gemini, $this->seedance, $this->minimax, $this->apimart] as $a) {
            if ($a->supports($model)) {
                return $a;
            }
        }throw new RuntimeException('No video adapter is registered for '.$model->provider->code.'.');
    }

    public function supports(AiModel $model): bool
    {
        try {
            $this->adapter($model);

            return true;
        } catch (RuntimeException) {
            return false;
        }
    }

    public function configured(AiModel $model): bool
    {
        try {
            return $this->adapter($model)->configured($model);
        } catch (RuntimeException) {
            return false;
        }
    }
}
