<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Http\Controllers\Controller;
use App\Jobs\ExecuteScheduledAiGeneration;
use App\Models\Business;
use App\Models\GeneratedAsset;
use App\Services\AI\MarketingImageService;
use App\Services\AI\MediaTrainingGateService;
use App\Services\Billing\CreditReservationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ImageGenerationController extends Controller
{
    public function __construct(private MarketingImageService $images, private MediaTrainingGateService $gate, private CreditReservationService $reservations) {}

    private function business(): Business
    {
        return Business::whereKey(session('active_business_id'))->whereNull('deleted_at')->firstOrFail();
    }

    public function configuration()
    {
        return response()->json($this->images->configuration($this->business()));
    }

    public function enqueue(Request $request)
    {
        $business = $this->business();
        $data = $request->validate(['prompt' => 'required|string|max:8000', 'aspect_ratio' => ['required', Rule::in(['1:1', '16:9', '9:16'])], 'style' => 'required|string|max:100', 'model_id' => 'required|integer', 'branch_id' => 'nullable|string', 'brand_ambassador_id' => 'nullable|string', 'use_brand_ambassador' => 'boolean', 'specialized_prompt' => 'boolean', 'scheduled_at' => 'nullable|date', 'schedule_frequency' => ['nullable', Rule::in(['single', 'daily', 'weekly'])], 'schedule_until' => 'nullable|date|after_or_equal:scheduled_at', 'auto_prompt' => 'boolean']);
        $branchId = $data['branch_id'] ?? null;
        if ($branchId) {
            $branchId = DB::table('branches')->where('business_id', $business->id)->where('public_id', $branchId)->whereNull('deleted_at')->value('id');
        }if (($data['branch_id'] ?? null) && ! $branchId) {
            abort(422, 'Selected branch is invalid.');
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
        $cfg = $this->images->configuration($business);
        $model = collect($cfg['image_models'])->firstWhere('id', (int) $data['model_id']);
        abort_unless($model, 422, 'Selected image model is unavailable.');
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
        $baseKey = (string) ($request->header('Idempotency-Key') ?: 'web-image-'.Str::uuid());
        $ids = [];
        foreach ($dates as $i => $date) {
            $key = $baseKey.'-'.$i;
            $existing = DB::table('credit_reservations')->where('idempotency_key', $key)->where('business_id', $business->id)->first();
            if ($existing) {
                $ids[] = (int) $existing->reference_id;

                continue;
            }
            $jobId = DB::table('scheduled_jobs')->insertGetId(['business_id' => $business->id, 'job_type' => 'ai_image_generation', 'scheduled_at' => $date, 'status' => $date->lte(now()) ? 'queued' : 'pending', 'attempts' => 0, 'payload' => json_encode([]), 'created_at' => now(), 'updated_at' => now()]);
            try {
                $reservation = $this->reservations->reserve($business->id, (int) $model['credits'], 'ai_image_generation', 'scheduled_job', (string) $jobId, $key);
            } catch (\Throwable $e) {
                DB::table('scheduled_jobs')->where('id', $jobId)->delete();
                throw $e;
            }
            $payload = array_merge($data, ['requested_by' => $request->user()->id, 'credit_reservation_id' => $reservation->id, '_auto_prompt' => (bool) ($data['auto_prompt'] ?? false), 'schedule_frequency' => $frequency]);
            unset($payload['scheduled_at'],$payload['schedule_until'],$payload['auto_prompt']);
            DB::table('scheduled_jobs')->where('id', $jobId)->update(['payload' => json_encode($payload)]);
            $ids[] = $jobId;
            if ($date->lte(now())) {
                ExecuteScheduledAiGeneration::dispatch($jobId);
            }
        }

        return response()->json(['status' => 'queued', 'job_ids' => $ids, 'job_id' => $ids[0] ?? null, 'scheduled_at' => $start->toIso8601String(), 'occurrences' => count($ids)], 202);
    }

    public function status(int $job)
    {
        $business = $this->business();
        $row = DB::table('scheduled_jobs')->where('id', $job)->where('business_id', $business->id)->first();
        abort_unless($row, 404);
        $payload = json_decode((string) $row->payload, true) ?: [];
        abort_unless((int) ($payload['requested_by'] ?? 0) === auth()->id(), 403);
        $result = $payload['result'] ?? null;

        return response()->json(['id' => $row->id, 'status' => $row->status, 'progress' => match ($row->status) {
            'pending' => 0,'queued' => 10,'processing' => 60,'completed' => 100,'failed' => 100,default => 5
        }, 'result' => $result, 'error' => $row->status === 'failed' ? $row->error_message : null]);
    }

    public function library(Request $request)
    {
        $q = GeneratedAsset::with(['model:id,name', 'contentPrompt:id,prompt,parameters', 'aiGeneration:id,credits_charged,latency_ms,created_by'])->where('business_id', $this->business()->id)->where('asset_type', 'image')->where('status', 'ready')->whereHas('aiGeneration', fn ($x) => $x->where('created_by', auth()->id()))->latest('id');
        if (session('active_branch_id')) {
            $q->whereHas('contentProject', fn ($x) => $x->where('branch_id', session('active_branch_id')));
        }
        $page = $q->paginate(min(48, max(6, (int) $request->input('per_page', 18))));
        $page->getCollection()->transform(fn ($a) => $this->assetData($a));

        return response()->json($page);
    }

    public function show(GeneratedAsset $asset)
    {
        abort_unless($asset->business_id === $this->business()->id && $asset->asset_type === 'image' && $asset->aiGeneration()->where('created_by', auth()->id())->exists(), 404);
        $asset->load(['model', 'contentPrompt', 'aiGeneration']);
        $ids = GeneratedAsset::where('business_id', $asset->business_id)->where('asset_type', 'image')->where('status', 'ready')->whereHas('aiGeneration', fn ($x) => $x->where('created_by', auth()->id()));

        return response()->json(['asset' => $this->assetData($asset), 'previous_id' => (clone $ids)->where('id', '<', $asset->id)->orderByDesc('id')->value('public_id'), 'next_id' => (clone $ids)->where('id', '>', $asset->id)->orderBy('id')->value('public_id')]);
    }

    public function download(GeneratedAsset $asset)
    {
        abort_unless($asset->business_id === $this->business()->id && $asset->asset_type === 'image' && $asset->aiGeneration()->where('created_by', auth()->id())->exists(), 404);
        abort_unless(Storage::disk('public')->exists($asset->file_path), 404);

        return Storage::disk('public')->download($asset->file_path, basename($asset->file_path));
    }

    private function assetData($a): array
    {
        $m = $a->metadata ?: [];
        $p = $a->contentPrompt?->parameters ?: [];

        return ['id' => $a->public_id, 'image_url' => Storage::disk('public')->url($a->file_path), 'prompt' => $p['original_prompt'] ?? $a->contentPrompt?->prompt, 'enhanced_prompt' => $p['enhanced_prompt'] ?? null, 'style' => $m['style'] ?? $p['selected_style'] ?? null, 'aspect_ratio' => $m['aspect_ratio'] ?? null, 'model' => $a->model?->name, 'credits' => $a->aiGeneration?->credits_charged, 'generation_time_ms' => $a->aiGeneration?->latency_ms, 'created_at' => (string) $a->created_at];
    }
}
