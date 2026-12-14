<?php

namespace App\Services\AI;

use Illuminate\Validation\ValidationException;

class MediaTrainingGateService
{
    public const REQUIRED_PERCENTAGE = 50.0;

    public function __construct(private readonly TrainingService $training) {}

    public function status(int $businessId, ?int $branchId = null): array
    {
        $percentage = $this->training->progress($businessId, $branchId);

        return [
            'eligible' => $percentage >= self::REQUIRED_PERCENTAGE,
            'completion_percentage' => round($percentage, 2),
            'required_percentage' => self::REQUIRED_PERCENTAGE,
            'scope' => $branchId ? 'branch' : 'business',
        ];
    }

    public function ensureEligible(int $businessId, ?int $branchId = null, string $action = 'generating images or videos'): array
    {
        $status = $this->status($businessId, $branchId);

        if (! $status['eligible']) {
            throw ValidationException::withMessages([
                'ai_training' => [sprintf(
                    'Complete at least %.0f%% AI Training for the selected %s before %s. Current progress: %s%%.',
                    self::REQUIRED_PERCENTAGE,
                    $status['scope'],
                    $action,
                    rtrim(rtrim(number_format($status['completion_percentage'], 2, '.', ''), '0'), '.')
                )],
            ]);
        }

        return $status;
    }
}
