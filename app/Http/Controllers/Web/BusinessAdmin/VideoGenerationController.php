<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Http\Controllers\Controller;
use App\Jobs\ExecuteScheduledAiGeneration;
use App\Models\Business;
use App\Services\AI\MarketingVideoService;
use App\Services\AI\MediaTrainingGateService;
use App\Services\Billing\CreditReservationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class VideoGenerationController extends Controller
{
    public function __construct(private MarketingVideoService $videos, private MediaTrainingGateService $gate, private CreditReservationService $reservations) {}

    private function business(): Business
    {
        return Business::whereKey(session('active_business_id'))->whereNull('deleted_at')->firstOrFail();
    }

    public function enqueue(Request $request, string $experience = 'video')
    {
        abort_unless(in_array($experience, ['video', 'motion'], true), 404);
        $business = $this->business();
        if ($request->has('aspect_ratio')) {
            $request->merge(['aspect_ratio' => MarketingVideoService::ratio($request->input('aspect_ratio'))]);
        }
        $data = $request->validate(['prompt' => 'required|string|max:20000', 'model_id' => 'required|integer', 'aspect_ratio' => ['required', Rule::in(['16:9', '9:16', '4:3', '1:1', '3:4', '21:9', '3:2', '2:3', 'adaptive'])], 'resolution' => 'nullable|string|max:10', 'duration_seconds' => 'nullable|integer|in:-1,4,5,6,7,8,9,10,11,12,13,14,15,16,17,18,19,20,21,22,23,24,25,26,27,28,29,30', 'input_mode' => 'nullable|in:standard,start_end,any_frame', 'generate_audio' => 'boolean', 'branch_id' => 'nullable|string|max:26', 'source_asset_id' => 'nullable|string|max:26', 'start_asset_id' => 'nullable|string|max:26', 'end_asset_id' => 'nullable|string|max:26', 'reference_asset_ids' => 'nullable|array|max:30', 'reference_asset_ids.*' => 'string|max:26', 'scheduled_at' => 'nullable|date', 'schedule_frequency' => 'nullable|in:single,daily,weekly', 'schedule_until' => 'nullable|date|after_or_equal:scheduled_at', 'auto_prompt' => 'boolean', 'use_brand_ambassador' => 'boolean', 'brand_ambassador_id' => 'nullable|string|max:26']);
        $branchId = null;
        if (filled($data['branch_id'] ?? null)) {
            $branchId = DB::table('branches')->where('business_id', $business->id)->where('public_id', $data['branch_id'])->whereNull('deleted_at')->value('id');
            abort_unless($branchId, 422, 'Selected branch is invalid.');
        }
        $data['branch_id'] = $branchId;
        $ambassadorPublicId = $data['brand_ambassador_id'] ?? null;
        if ($request->boolean('use_brand_ambassador')) {
            abort_unless($ambassadorPublicId, 422, 'Select an owned Brand Ambassador.');
            $ambassadorId = DB::table('brand_ambassador_subscriptions as subscriptions')
                ->join('brand_ambassadors as ambassadors', 'ambassadors.id', '=', 'subscriptions.brand_ambassador_id')
                ->where('subscriptions.business_id', $business->id)
                ->where('ambassadors.public_id', $ambassadorPublicId)
                ->where('subscriptions.status', 'active')->where('subscriptions.current_period_end', '>', now())
                ->value('ambassadors.id');
            abort_unless($ambassadorId, 422, 'Selected Brand Ambassador is not owned or its license has expired.');
            $data['brand_ambassador_id'] = (int) $ambassadorId;
        } else {
            $data['brand_ambassador_id'] = null;
        }
        $this->gate->ensureEligible($business->id, $branchId);
        $config = $this->videos->configuration($business);
        $model = collect($config['models'])->firstWhere('id', (int) $data['model_id']);
        abort_unless($model && $model['available'], 422, MarketingVideoService::UNAVAILABLE);
        $references = array_values(array_unique(array_filter(array_merge([$data['source_asset_id'] ?? null, $data['start_asset_id'] ?? null, $data['end_asset_id'] ?? null], $data['reference_asset_ids'] ?? []))));
        if ($references) {
            $valid = DB::table('generated_assets')->join('ai_generations', 'ai_generations.id', '=', 'generated_assets.ai_generation_id')->where('generated_assets.business_id', $business->id)->where('generated_assets.asset_type', 'image')->where('generated_assets.status', 'ready')->where('ai_generations.user_id', $request->user()->id)->whereIn('generated_assets.public_id', $references)->pluck('generated_assets.public_id')->all();
            abort_unless(count($valid) === count($references), 422, 'Select source images from your own image library.');
        }
        $data['source_asset_id'] = $data['start_asset_id'] ?? ($data['source_asset_id'] ?? ($references[0] ?? null));
        $data['reference_asset_ids'] = ($data['input_mode'] ?? 'standard') === 'standard'
            ? array_values(array_diff($references, [$data['source_asset_id']])) : $references;
        $caps = $model['capabilities'];
        $data['resolution'] ??= in_array('720p', $caps['resolutions'], true) ? '720p' : $caps['resolutions'][0];
        $durations = ((array) $caps['duration_by_resolution'])[$data['resolution']] ?? $caps['durations'];
        $duration = (int) ($data['duration_seconds'] ?? $durations[0]);
        abort_unless(in_array($duration, $durations, true) || ($duration === -1 && ($caps['auto_duration'] ?? false)), 422, 'Select a supported duration for this model.');
        abort_unless(in_array($data['resolution'] ?? '720p', $caps['resolutions'], true), 422, 'Select a supported resolution for this model.');
        abort_unless(in_array($data['aspect_ratio'], $caps['ratios'], true), 422, 'Select a supported aspect ratio for this model.');
        abort_unless(in_array($data['input_mode'] ?? 'standard', $caps['modes'], true), 422, 'Select a supported reference mode for this model.');
        $totalImages = count($references) + ($request->boolean('use_brand_ambassador') ? 1 : 0);
        abort_unless($totalImages <= $caps['max_references'], 422, 'Too many reference images for this model.');
        abort_if(is_array($caps['reference_counts'] ?? null) && ! in_array($totalImages, $caps['reference_counts'], true), 422, 'Omni Ext accepts 1 or 3 images, not 2.');
        abort_if(($caps['frames_need_adaptive'] ?? false) && $data['source_asset_id'] && ($data['input_mode'] ?? 'standard') !== 'any_frame' && ! $request->boolean('use_brand_ambassador') && $data['aspect_ratio'] !== 'adaptive', 422, 'Seedance uses the image\'s own shape for start and end frames. Select Adaptive, or Any-frame references for a fixed ratio.');
        unset($data['start_asset_id'],$data['end_asset_id']);
        $start = isset($data['scheduled_at']) ? Carbon::parse($data['scheduled_at']) : now();
        $frequency = $data['schedule_frequency'] ?? 'single';
        $until = isset($data['schedule_until']) ? Carbon::parse($data['schedule_until'])->endOfDay() : $start->copy();
        $dates = [];
        $cursor = $start->copy();
        do {
            $dates[] = $cursor->copy();
            if ($frequency === 'single') {
                break;
            }$cursor = $frequency === 'weekly' ? $cursor->addWeek() : $cursor->addDay();
        } while ($cursor->lte($until) && count($dates) < 366);
        $base = (string) ($request->header('Idempotency-Key') ?: 'web-'.$experience.'-'.Str::uuid());
        $ids = [];
        foreach ($dates as $i => $date) {
            $key = $base.'-'.$i;
            if ($old = DB::table('credit_reservations')->where('idempotency_key', $key)->where('business_id', $business->id)->first()) {
                $ids[] = (int) $old->reference_id;

                continue;
            }$job = DB::table('scheduled_jobs')->insertGetId(['business_id' => $business->id, 'job_type' => 'ai_video_generation', 'scheduled_at' => $date, 'status' => $date->lte(now()) ? 'queued' : 'pending', 'attempts' => 0, 'payload' => json_encode([]), 'created_at' => now(), 'updated_at' => now()]);
            try {
                $reservation = $this->reservations->reserve($business->id, (int) $model['credits'], 'ai_'.$experience.'_generation', 'scheduled_job', (string) $job, $key);
            } catch (\Throwable $e) {
                DB::table('scheduled_jobs')->where('id', $job)->delete();
                throw $e;
            }
            $payload = array_merge($data, ['requested_by' => $request->user()->id, 'credit_reservation_id' => $reservation->id, 'experience' => $experience, '_auto_prompt' => $experience === 'video' ? false : (bool) ($data['auto_prompt'] ?? false), 'schedule_frequency' => $frequency]);
            unset($payload['scheduled_at'],$payload['schedule_until'],$payload['auto_prompt']);
            DB::table('scheduled_jobs')->where('id', $job)->update(['payload' => json_encode($payload)]);
            $ids[] = $job;
            if ($date->lte(now())) {
                ExecuteScheduledAiGeneration::dispatch($job);
            }
        }

        return response()->json(['status' => $start->isFuture() ? 'scheduled' : 'queued', 'schedule_count' => count($ids), 'job_id' => $ids[0] ?? null, 'job_ids' => $ids, 'occurrences' => count($ids), 'scheduled_at' => $start->toIso8601String()], 202);
    }

    public function status(string $job)
    {
        abort_unless(filter_var($job, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false, 404);
        $row = DB::table('scheduled_jobs')->where('id', $job)->where('business_id', $this->business()->id)
            ->where('job_type', 'ai_video_generation')->first();
        abort_unless($row, 404);
        $p = json_decode((string) $row->payload, true) ?: [];
        abort_unless((int) ($p['requested_by'] ?? 0) === auth()->id(), 403);
        $result = $p['result'] ?? null;
        if ($row->reference_id) {
            $asset = DB::table('generated_assets')->where('business_id', $row->business_id)
                ->where('asset_type', 'video')->where('public_id', $row->reference_id)->first();
            if ($asset) {
                $result = ['asset_id' => $asset->public_id, 'status' => $asset->status, 'video_url' => $asset->file_path ? url('/storage/'.$asset->file_path) : null, 'thumbnail_url' => $asset->thumbnail_path ? url('/storage/'.$asset->thumbnail_path) : null, 'error' => data_get(json_decode((string) $asset->metadata, true), 'error')];
            }
        }

        // Already-open studio tabs still read job_id from every status response.
        return response()->json(['id' => $row->id, 'job_id' => $row->id, 'status' => $row->status, 'progress' => match ($row->status) {
            'pending' => 0,'queued' => 8,'processing' => 60,'completed' => 100,'failed' => 100,default => 5
        }, 'result' => $result, 'error' => $row->status === 'failed' ? $row->error_message : null]);
    }
}
