<?php

namespace App\Services\AI\Video;

use App\Models\AiModel;

interface VideoProviderAdapter
{
    public function supports(AiModel $model): bool;

    public function configured(AiModel $model): bool;

    public function start(AiModel $model, array $instance, array $parameters): array;

    public function status(AiModel $model, string $operation): array;

    public function download(AiModel $model, string $url): string;
}
