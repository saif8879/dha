<?php

namespace App\Jobs;

use App\Models\Business;
use App\Models\User;
use App\Services\AI\MarketingImageService;
use App\Services\AI\MarketingVideoService;
use App\Services\AI\MediaTrainingGateService;
use App\Services\Billing\CreditReservationService;
use App\Support\ImageGenerationFailure;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class ExecuteScheduledAiGeneration implements ShouldQueue
{
    use Queueable;

    public int $timeout = 900;

    public int $tries = 2;

    public function __construct(public int $scheduledJobId)
    {
        $this->onQueue('ai-generation');
    }

    public function middleware(): array
    {
        return [(new WithoutOverlapping('scheduled-generation-'.$this->scheduledJobId))->releaseAfter(30)->expireAfter(960)];
    }

    public function handle(MarketingImageService $images, MarketingVideoService $videos, MediaTrainingGateService $mediaTrainingGate, CreditReservationService $creditReservations): void
    {
        $job = DB::table('scheduled_jobs')->where('id', $this->scheduledJobId)->first();
        if (! $job || ! in_array($job->status, ['queued', 'processing'], true)) {
            return;
        }
        $payload = json_decode((string) $job->payload, true) ?: [];
        if ($job->reference_type === 'generated_asset' && ! empty($payload['result']['asset_id'])) {
            // Provider polling owns the already-started video; do not start it again.
            return;
        }
        $business = Business::findOrFail($job->business_id);
        $user = User::findOrFail((int) ($payload['requested_by'] ?? 0));
        DB::table('scheduled_jobs')->where('id', $job->id)->update(['status' => 'processing', 'started_at' => now(), 'attempts' => ((int) $job->attempts) + 1, 'updated_at' => now()]);
        try {
            // AI Training is required for images only; videos can be made without it.
            if ($job->job_type === 'ai_image_generation') {
                $mediaTrainingGate->ensureEligible((int) $job->business_id, isset($payload['branch_id']) ? (int) $payload['branch_id'] : null);
            }
            unset($payload['requested_by']);
            $autoPrompt = (bool) ($payload['_auto_prompt'] ?? false);
            unset($payload['_auto_prompt'], $payload['schedule_frequency']);
            if ($autoPrompt && empty($payload['_generated_prompt'])) {
                $branch = filled($payload['branch_id'] ?? null) ? DB::table('branches')->where('id', $payload['branch_id'])->value('name') : null;
                $products = DB::table('catalog_products')->where('business_id', $business->id)->where('status', 'active')->latest('id')->limit(6)->pluck('name')->all();
                $payload['prompt'] = 'Create a fresh, professional, non-repetitive marketing creative for '.$business->name
                    .($branch ? ' and its '.$branch.' branch' : '').' for '.now()->format('l, d F Y')
                    .'. Promote a relevant product or service from: '.implode(', ', $products)
                    .'. Use a new hook, composition, campaign idea and call to action. Do not auto-post it anywhere.';
                $payload = DB::transaction(function () use ($job, $payload, $business, $user, $images, $videos) {
                    $promptResult = $job->job_type === 'ai_image_generation'
                        ? $images->generatePrompt($business, $user, $payload)
                        : $videos->enhancePrompt($business, $user, $payload);
                    $payload['prompt'] = $promptResult['prompt'];
                    $payload['specialized_prompt'] = true;
                    $payload['_generated_prompt'] = $promptResult;
                    // Persist the billed prompt before media generation so a retry can reuse it.
                    DB::table('scheduled_jobs')->where('id', $job->id)->update([
                        'payload' => json_encode(array_merge($payload, ['_auto_prompt' => true, 'requested_by' => $user->id])),
                        'updated_at' => now(),
                    ]);

                    return $payload;
                });
            }
            if ($job->job_type === 'ai_video_generation') {
                $payload['scheduled_job_id'] = (int) $job->id;
            }
            $result = $job->job_type === 'ai_image_generation'
                ? $images->generateImage($business, $user, $payload)
                : $videos->start($business, $user, $payload);
            if ($job->job_type === 'ai_video_generation' && ($result['status'] ?? null) === 'processing') {
                DB::table('scheduled_jobs')->where('id', $job->id)->update(['status' => 'processing', 'reference_type' => 'generated_asset', 'reference_id' => $result['asset_id'] ?? null, 'payload' => json_encode(array_merge($payload, ['requested_by' => $user->id, 'result' => $result])), 'updated_at' => now()]);

                return;
            }
            DB::table('scheduled_jobs')->where('id', $job->id)->update([
                'status' => 'completed', 'completed_at' => now(), 'reference_type' => 'generated_asset',
                'reference_id' => $result['asset_id'] ?? $result['generation_id'] ?? null,
                'payload' => json_encode(array_merge($payload, ['requested_by' => $user->id, 'result' => $result])), 'error_message' => null, 'updated_at' => now(),
            ]);
            $mediaType = $job->job_type === 'ai_video_generation' ? 'video' : 'image';
            $route = $mediaType === 'video' ? '/ai-studio/video-library' : '/ai-studio/generated-images';
            DB::table('notifications')->insert([
                'id' => (string) Str::uuid(),
                'type' => 'ai_generation_scheduled_complete',
                'notifiable_type' => User::class,
                'notifiable_id' => (string) $user->id,
                'data' => json_encode([
                    'title' => $mediaType === 'video' ? 'Your scheduled video is ready' : 'Your scheduled creative is ready',
                    'message' => $mediaType === 'video'
                        ? 'Your AI-generated video is ready to preview and download.'
                        : 'A fresh AI image has been added to your creative library.',
                    'business_id' => $business->public_id,
                    'media_type' => $mediaType,
                    'resource_type' => 'generated_asset',
                    'resource_id' => $result['asset_id'] ?? null,
                    'asset_id' => $result['asset_id'] ?? null,
                    'route' => $route,
                    'action_label' => $mediaType === 'video' ? 'Watch video' : 'View creative',
                    'thumbnail_url' => $result['thumbnail_url'] ?? ($result['image_url'] ?? null),
                ]),
                'read_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (Throwable $e) {
            if ($job->job_type === 'ai_image_generation') {
                $payload['failure'] = ImageGenerationFailure::describe($e);
                DB::table('scheduled_jobs')->where('id', $job->id)->update(['payload' => json_encode($payload)]);
            }
            $creditReservations->release(isset($payload['credit_reservation_id']) ? (int) $payload['credit_reservation_id'] : null);
            DB::table('scheduled_jobs')->where('id', $job->id)->update(['status' => 'failed', 'completed_at' => now(), 'error_message' => mb_substr($e->getMessage(), 0, 255), 'updated_at' => now()]);
            throw $e;
        }
    }
}
