<?php

namespace App\Jobs;

use App\Models\Business;
use App\Models\GeneratedAsset;
use App\Models\User;
use App\Services\AI\MarketingVideoService;
use App\Services\Billing\CreditReservationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class PollVideoGeneration implements ShouldQueue
{
    use Queueable;

    public int $timeout = 240;

    public int $tries = 120;

    public function backoff(): int
    {
        return 15;
    }

    public function __construct(public string $assetId)
    {
        $this->onQueue('ai-generation');
    }

    public function handle(MarketingVideoService $videos, CreditReservationService $reservations): void
    {
        $asset = GeneratedAsset::with('aiGeneration')->where('public_id', $this->assetId)->where('asset_type', 'video')->first();
        if (! $asset || $asset->status !== 'processing') {
            return;
        }
        $business = Business::findOrFail($asset->business_id);
        $user = User::findOrFail($asset->aiGeneration->user_id);
        $jobId = (int) data_get($asset->aiGeneration->request_metadata, 'scheduled_job_id');
        try {
            $result = $videos->status($business, $user, $asset->public_id);
            if ($result['status'] === 'processing') {
                $this->release(15);

                return;
            }
            if ($result['status'] === 'failed') {
                if ($jobId) {
                    DB::table('scheduled_jobs')->where('id', $jobId)->update(['status' => 'failed', 'completed_at' => now(), 'error_message' => $result['error'] ?? 'Provider failed', 'updated_at' => now()]);
                }

                return;
            }
            if ($jobId) {
                $scheduled = DB::table('scheduled_jobs')->where('id', $jobId)->first();
                $payload = json_decode((string) $scheduled?->payload, true) ?: [];
                $payload['result'] = $result;
                DB::table('scheduled_jobs')->where('id', $jobId)->update(['status' => 'completed', 'completed_at' => now(), 'reference_type' => 'generated_asset', 'reference_id' => $result['asset_id'], 'payload' => json_encode($payload), 'error_message' => null, 'updated_at' => now()]);
            }
            DB::table('notifications')->insert([
                'id' => (string) Str::uuid(),
                'type' => 'ai_video_generation_complete',
                'notifiable_type' => User::class,
                'notifiable_id' => (string) $user->id,
                'data' => json_encode([
                    'title' => 'Your video is ready',
                    'message' => 'Your generated video is ready to preview and download.',
                    'business_id' => $business->public_id,
                    'media_type' => 'video',
                    'resource_type' => 'generated_asset',
                    'resource_id' => $result['asset_id'],
                    'asset_id' => $result['asset_id'],
                    'route' => '/ai-studio/video-library',
                    'action_label' => 'Watch video',
                    'thumbnail_url' => $result['thumbnail_url'] ?? null,
                ]),
                'read_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (Throwable $e) {
            if ($this->attempts() >= 119) {
                $reservations->release((int) data_get($asset->aiGeneration->request_metadata, 'credit_reservation_id'));
                $asset->update(['status' => 'failed', 'metadata' => array_merge($asset->metadata ?: [], ['error' => $e->getMessage()])]);
                if ($jobId) {
                    DB::table('scheduled_jobs')->where('id', $jobId)->update(['status' => 'failed', 'completed_at' => now(), 'error_message' => mb_strimwidth($e->getMessage(), 0, 255), 'updated_at' => now()]);
                }throw $e;
            }$this->release(20);
        }
    }
}
