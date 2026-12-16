<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Jobs\ExecuteScheduledAiGeneration;
use App\Models\CreditRateCard;
use App\Services\AI\MarketingImageService;
use App\Services\AI\MarketingVideoService;
use App\Services\AI\MediaTrainingGateService;
use App\Services\Api\ApiEndpointService;
use App\Services\Billing\CreditReservationService;
use App\Support\ApiResponse;
use App\Support\ImageGenerationFailure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ContentController extends Controller
{
    public function __construct(private readonly ApiEndpointService $endpoints, private readonly MarketingImageService $marketingImages, private readonly MarketingVideoService $marketingVideos, private readonly MediaTrainingGateService $mediaTrainingGate) {}

    public function getBusinessesContentProjects(Request $request): Response
    {
        return $this->endpoints->execute($request, 148);
    }

    public function createBusinessesContentProjects(Request $request): Response
    {
        return $this->endpoints->execute($request, 149);
    }

    public function createBusinessesContentPromptsGenerate(Request $request): Response
    {
        if (! config('services.ai.enabled', false) && $request->filled('topic')) {
            $legacy = $request->validate([
                'topic' => ['required', 'string', 'max:4000'],
                'channel' => ['nullable', 'string', 'max:100'],
            ]);

            return ApiResponse::success([
                'status' => 'pending_provider_configuration',
                'provider' => 'ai',
                'provider_configured' => false,
                'topic' => $legacy['topic'],
                'channel' => $legacy['channel'] ?? null,
            ], 'Prompt generation queued until an AI provider is configured', 202);
        }

        $data = $request->validate(['prompt' => ['nullable', 'string', 'max:4000'], 'aspect_ratio' => ['required', 'in:1:1,16:9,9:16'], 'style' => ['nullable', 'string', 'max:80'], 'branch_id' => ['nullable', 'string', 'max:26'], 'product_id' => ['nullable', 'string', 'max:26'], 'use_brand_ambassador' => ['nullable', 'boolean'], 'brand_ambassador_id' => ['nullable', 'string', 'max:26', 'required_if:use_brand_ambassador,true']]);
        $business = $request->attributes->get('business');
        $data['branch_id'] = $this->scopedId('branches', $business->id, $data['branch_id'] ?? null, 'branch');
        $data['product_id'] = $this->scopedId('catalog_products', $business->id, $data['product_id'] ?? null, 'product');
        // Prompts cost credits, so they follow the same training rule as the images and videos they are for.
        $this->mediaTrainingGate->ensureEligible($business->id, $data['branch_id'], 'using AI prompts');
        $data['use_brand_ambassador'] = (bool) ($data['use_brand_ambassador'] ?? false);
        $data['brand_ambassador_id'] = $this->ownedAmbassadorId($business->id, $data['use_brand_ambassador'], $data['brand_ambassador_id'] ?? null);

        return ApiResponse::success($this->marketingImages->generatePrompt($business, $request->user(), $data), 'AI marketing prompt generated');
    }

    public function getBusinessesImageGenerationConfiguration(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $configuration = $this->marketingImages->configuration($business);
        $configuration['training_gate'] = $this->mediaTrainingGate->status($business->id);

        return ApiResponse::success($configuration, 'Image generation configuration loaded');
    }

    public function getAdminImageCreditRates(Request $request): Response
    {
        abort_unless($request->user()?->platform_role === 'super_admin', 403);

        return ApiResponse::success(CreditRateCard::with(['provider:id,code,name', 'model:id,code,name'])
            ->whereIn('feature_code', ['ai_marketing_prompt', 'ai_image_generation'])->orderBy('feature_code')->get(), 'AI creative credit rates loaded');
    }

    public function updateAdminImageCreditRates(Request $request): Response
    {
        abort_unless($request->user()?->platform_role === 'super_admin', 403);
        $data = $request->validate(['rates' => ['required', 'array', 'min:1'], 'rates.*.feature_code' => ['required', 'in:ai_marketing_prompt,ai_image_generation'], 'rates.*.model_id' => ['nullable', 'integer', 'exists:ai_models,id'], 'rates.*.credits' => ['required', 'integer', 'min:1', 'max:100000']]);
        foreach ($data['rates'] as $rate) {
            CreditRateCard::updateOrCreate(
                ['feature_code' => $rate['feature_code'], 'provider_id' => null, 'model_id' => $rate['model_id'] ?? null],
                ['unit_type' => 'generation', 'unit_size' => 1, 'credits_per_unit' => $rate['credits'], 'minimum_credits' => $rate['credits'], 'effective_from' => now(), 'is_active' => '1']
            );
        }

        return $this->getAdminImageCreditRates($request);
    }

    public function getBusinessesContentPrompts(Request $request): Response
    {
        return $this->endpoints->execute($request, 151);
    }

    public function createBusinessesImagesGenerate(Request $request): Response
    {
        $data = $request->validate(['prompt' => ['required_without:scheduled_at', 'nullable', 'string', 'max:8000'], 'aspect_ratio' => ['required', 'in:1:1,16:9,9:16'], 'style' => ['nullable', 'string', 'max:80'], 'model_id' => ['required', 'integer', 'exists:ai_models,id'], 'branch_id' => ['nullable', 'string', 'max:26'], 'specialized_prompt' => ['nullable', 'boolean'], 'use_brand_ambassador' => ['nullable', 'boolean'], 'brand_ambassador_id' => ['nullable', 'string', 'max:26', 'required_if:use_brand_ambassador,true'], 'scheduled_at' => ['nullable', 'date', 'after:now'], 'schedule_interval_hours' => ['nullable', 'integer', 'in:1,24'], 'schedule_frequency' => ['nullable', 'in:single,daily,weekly'], 'schedule_until' => ['nullable', 'date', 'after_or_equal:scheduled_at'], 'auto_prompt' => ['nullable', 'boolean']]);
        $business = $request->attributes->get('business');
        $data['branch_id'] = $this->scopedId('branches', $business->id, $data['branch_id'] ?? null, 'branch');
        $this->mediaTrainingGate->ensureEligible($business->id, $data['branch_id']);
        $data['use_brand_ambassador'] = (bool) ($data['use_brand_ambassador'] ?? false);
        $data['brand_ambassador_id'] = $this->ownedAmbassadorId($business->id, $data['use_brand_ambassador'], $data['brand_ambassador_id'] ?? null);
        if (filled($data['scheduled_at'] ?? null)) {
            return $this->scheduleGeneration($request, $business, 'ai_image_generation', $data);
        }
        unset($data['scheduled_at']);
        if ($request->boolean('async')) {
            $id = DB::transaction(function () use ($business, $request, $data) {
                $id = DB::table('scheduled_jobs')->insertGetId([
                    'business_id' => $business->id, 'job_type' => 'ai_image_generation',
                    'scheduled_at' => now(), 'status' => 'queued', 'attempts' => 0,
                    'payload' => json_encode($data + ['requested_by' => $request->user()->id]),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                ExecuteScheduledAiGeneration::dispatch($id)->afterCommit();

                return $id;
            });

            return ApiResponse::success(['job_id' => (string) $id, 'status' => 'queued'], 'Image generation queued', 202);
        }
        $result = $this->marketingImages->generateImage($business, $request->user(), $data);

        return ApiResponse::success($result, 'Image generated');
    }

    private function scopedId(string $table, int $businessId, mixed $identifier, string $label): ?int
    {
        if (blank($identifier)) {
            return null;
        }
        $id = DB::table($table)->where('business_id', $businessId)
            ->where(fn ($query) => $query->where('public_id', (string) $identifier)
                ->when(is_numeric($identifier), fn ($query) => $query->orWhere('id', (int) $identifier)))
            ->value('id');
        abort_unless($id, 422, "Selected {$label} is unavailable for this business.");

        return (int) $id;
    }

    private function ownedAmbassadorId(int $businessId, bool $use, mixed $identifier): ?int
    {
        if (! $use) {
            return null;
        }
        $id = DB::table('brand_ambassador_subscriptions as subscriptions')
            ->join('brand_ambassadors as ambassadors', 'ambassadors.id', '=', 'subscriptions.brand_ambassador_id')
            ->where('subscriptions.business_id', $businessId)
            ->where('subscriptions.status', 'active')
            ->where('subscriptions.current_period_end', '>', now())
            ->where(function ($query) use ($identifier) {
                $query->where('ambassadors.public_id', (string) $identifier);
                if (is_numeric($identifier)) {
                    $query->orWhere('ambassadors.id', (int) $identifier);
                }
            })->value('ambassadors.id');
        abort_unless($id, 422, 'Select an active Brand Ambassador owned by this business.');

        return (int) $id;
    }

    public function getBusinessesGenerations(Request $request): Response
    {
        return $this->endpoints->execute($request, 153);
    }

    public function createBusinessesImagesVariations(Request $request): Response
    {
        return $this->endpoints->execute($request, 154);
    }

    public function createBusinessesVideosGenerate(Request $request): Response
    {
        $this->normalizeAspectRatio($request);
        $data = $request->validate(['prompt' => ['required', 'string', 'max:20000'], 'aspect_ratio' => ['required', 'in:16:9,4:3,1:1,3:4,9:16,21:9,adaptive'], 'model_id' => ['required', 'integer', 'exists:ai_models,id'], 'branch_id' => ['nullable', 'string', 'max:26'], 'source_asset_id' => ['nullable', 'string', 'max:26'], 'duration_seconds' => ['nullable', 'integer', 'in:-1,4,5,6,7,8,9,10,11,12,13,14,15,16,17,18,19,20,21,22,23,24,25,26,27,28,29,30'], 'resolution' => ['nullable', 'string', 'max:10'], 'input_mode' => ['nullable', 'in:standard,start_end,any_frame'], 'generate_audio' => ['nullable', 'boolean'], 'camera_motion' => ['nullable', 'in:from_prompt,360_orbit,fpv_first_person,micro_zoom,cyber_rain,volumetric_layers'], 'reference_asset_ids' => ['nullable', 'array', 'max:30'], 'reference_asset_ids.*' => ['string', 'max:26'], 'scheduled_at' => ['nullable', 'date', 'after:now'], 'schedule_interval_hours' => ['nullable', 'integer', 'in:1,24'], 'schedule_frequency' => ['nullable', 'in:single,daily,weekly'], 'schedule_until' => ['nullable', 'date', 'after_or_equal:scheduled_at'], 'auto_prompt' => ['nullable', 'boolean'], 'use_brand_ambassador' => ['nullable', 'boolean'], 'brand_ambassador_id' => ['nullable', 'string', 'max:26', 'required_if:use_brand_ambassador,true']]);
        $business = $request->attributes->get('business');
        $data['branch_id'] = $this->scopedId('branches', $business->id, $data['branch_id'] ?? null, 'branch');
        $this->mediaTrainingGate->ensureEligible($business->id, $data['branch_id']);
        $data['use_brand_ambassador'] = (bool) ($data['use_brand_ambassador'] ?? false);
        $data['brand_ambassador_id'] = $this->ownedAmbassadorId($business->id, $data['use_brand_ambassador'], $data['brand_ambassador_id'] ?? null);
        if (filled($data['scheduled_at'] ?? null)) {
            return $this->scheduleGeneration($request, $business, 'ai_video_generation', $data);
        }
        unset($data['scheduled_at']);

        return ApiResponse::success($this->marketingVideos->start($business, $request->user(), $data), 'Video generation started', 202);
    }

    public function getBusinessesMotionStudioConfiguration(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $configuration = $this->marketingVideos->configuration($business);
        $configuration['input_modes'] = [
            ['code' => 'standard', 'name' => 'Prompt / first frame', 'description' => 'Start with a prompt and an optional opening image.'],
            ['code' => 'start_end', 'name' => 'Start & End Frames', 'description' => 'Direct the opening and closing composition.'],
            ['code' => 'any_frame', 'name' => 'Any Frame References', 'description' => 'Use ordered campaign references throughout the motion.'],
        ];
        $configuration['resolutions'] = collect($configuration['models'])->flatMap(fn ($model) => data_get($model, 'capabilities.resolutions', []))->unique()->values();
        $configuration['duration'] = ['min' => 4, 'max' => 30, 'step' => 1, 'model_specific' => true];

        return ApiResponse::success($configuration, 'Motion Studio configuration loaded');
    }

    public function createBusinessesMotionStudioQuote(Request $request): Response
    {
        $data = $this->validateMotionStudio($request);
        $business = $request->attributes->get('business');
        $model = DB::table('ai_models')->where('id', $data['model_id'])->where('model_type', 'video')->where('is_active', true)->first();
        abort_unless($model, 422, 'Selected video model is unavailable.');
        $this->marketingVideos->ensureAvailable((int) $model->id);
        $settings = json_decode((string) $model->settings, true) ?: [];
        abort_unless(in_array($data['input_mode'], $settings['modes'] ?? ['start_end', 'any_frame'], true), 422, 'Selected input mode is not supported by this model.');
        $durations = $settings['duration_by_resolution'][$data['resolution']] ?? $settings['durations'] ?? (str_contains(strtolower($model->code), 'veo') ? [8] : range((int) ($settings['duration_min'] ?? 4), (int) ($settings['duration_max'] ?? 8)));
        abort_unless(in_array((int) $data['duration_seconds'], array_map('intval', $durations), true) || ((int) $data['duration_seconds'] === -1 && ($settings['auto_duration'] ?? false)), 422, 'Selected model supports '.implode(', ', $durations).'-second videos only.');
        abort_unless(in_array($data['aspect_ratio'], $settings['ratios'] ?? ['16:9', '9:16'], true), 422, 'Selected aspect ratio is not supported by this model.');
        abort_unless(in_array($data['resolution'], $settings['resolutions'] ?? ['720p'], true), 422, 'Selected resolution is not supported by this model.');
        $credits = $this->marketingVideos->creditsForModel((int) $model->id);
        abort_unless($credits, 422, 'Selected video model has no active credit rate.');
        $quoteId = (string) Str::ulid();
        Cache::put('motion-quote:'.$quoteId, ['business_id' => $business->id, 'user_id' => $request->user()->id,
            'fingerprint' => hash('sha256', json_encode($data)), 'credits' => $credits], now()->addMinutes(5));

        return ApiResponse::success(['quote_id' => $quoteId, 'model_id' => (int) $model->id, 'model' => $model->name,
            'credits_required' => $credits, 'duration_seconds' => $data['duration_seconds'], 'resolution' => $data['resolution'],
            'input_count' => count($data['reference_asset_ids'] ?? []) + (filled($data['start_asset_id'] ?? null) ? 1 : 0) + (filled($data['end_asset_id'] ?? null) ? 1 : 0),
            'expires_at' => now()->addMinutes(5)->toIso8601String()], 'Motion quote ready');
    }

    public function createBusinessesMotionStudioGenerate(Request $request): Response
    {
        $data = $this->validateMotionStudio($request, true);
        $business = $request->attributes->get('business');
        $quote = Cache::pull('motion-quote:'.$data['quote_id']);
        $quotedInput = $data;
        unset($quotedInput['quote_id']);
        abort_unless($quote && (int) $quote['business_id'] === (int) $business->id && (int) $quote['user_id'] === (int) $request->user()->id
            && hash_equals((string) $quote['fingerprint'], hash('sha256', json_encode($quotedInput))), 422, 'Motion quote expired or inputs changed. Request a fresh quote.');
        $data['branch_id'] = $this->scopedId('branches', $business->id, $data['branch_id'] ?? null, 'branch');
        $this->mediaTrainingGate->ensureEligible($business->id, $data['branch_id']);
        $data['use_brand_ambassador'] = (bool) ($data['use_brand_ambassador'] ?? false);
        $data['brand_ambassador_id'] = $this->ownedAmbassadorId($business->id, $data['use_brand_ambassador'], $data['brand_ambassador_id'] ?? null);
        $references = array_values(array_unique(array_filter(array_merge(
            [$data['start_asset_id'] ?? null, $data['end_asset_id'] ?? null], $data['reference_asset_ids'] ?? []
        ))));
        if ($references) {
            $valid = DB::table('generated_assets')->where('business_id', $business->id)->where('asset_type', 'image')->where('status', 'ready')->whereIn('public_id', $references)->pluck('public_id')->all();
            abort_unless(count($valid) === count($references), 422, 'One or more reference images are unavailable.');
        }
        $data['source_asset_id'] = $data['start_asset_id'] ?? ($references[0] ?? null);
        $data['reference_asset_ids'] = $data['input_mode'] === 'standard' ? array_slice($references, 1) : $references;
        unset($data['start_asset_id'], $data['end_asset_id'], $data['quote_id']);
        if (filled($data['scheduled_at'] ?? null)) {
            return $this->scheduleGeneration($request, $business, 'ai_video_generation', $data);
        }
        unset($data['scheduled_at']);

        return ApiResponse::success($this->marketingVideos->start($business, $request->user(), $data), 'Motion generation started', 202);
    }

    /** "Adaptive" and " 16:9 " are accepted as "adaptive" and "16:9". */
    private function normalizeAspectRatio(Request $request): void
    {
        if ($request->has('aspect_ratio')) {
            $request->merge(['aspect_ratio' => MarketingVideoService::ratio($request->input('aspect_ratio'))]);
        }
    }

    private function validateMotionStudio(Request $request, bool $confirming = false): array
    {
        $this->normalizeAspectRatio($request);

        return $request->validate([
            'quote_id' => [$confirming ? 'required' : 'nullable', 'string', 'max:26'],
            'prompt' => ['required_without:scheduled_at', 'nullable', 'string', 'max:20000'], 'model_id' => ['required', 'integer', 'exists:ai_models,id'],
            'input_mode' => ['required', 'in:standard,start_end,any_frame'], 'aspect_ratio' => ['required', 'in:16:9,4:3,1:1,3:4,9:16,21:9,adaptive'],
            'resolution' => ['required', 'in:360p,480p,720p,768p,1080p,4k'], 'duration_seconds' => ['required', 'integer', 'in:-1,4,5,6,7,8,9,10,11,12,13,14,15,16,17,18,19,20,21,22,23,24,25,26,27,28,29,30'],
            'generate_audio' => ['nullable', 'boolean'], 'camera_motion' => ['nullable', 'in:from_prompt,360_orbit,fpv_first_person,micro_zoom,cyber_rain,volumetric_layers'], 'start_asset_id' => ['nullable', 'string', 'max:26'],
            'end_asset_id' => ['nullable', 'string', 'max:26'], 'reference_asset_ids' => ['nullable', 'array', 'max:30'],
            'reference_asset_ids.*' => ['string', 'max:26'], 'branch_id' => ['nullable', 'string', 'max:26'],
            'scheduled_at' => ['nullable', 'date', 'after:now'], 'schedule_interval_hours' => ['nullable', 'integer', 'in:1,24'], 'schedule_frequency' => ['nullable', 'in:single,daily,weekly'],
            'schedule_until' => ['nullable', 'date', 'after_or_equal:scheduled_at'], 'auto_prompt' => ['nullable', 'boolean'],
            'use_brand_ambassador' => ['nullable', 'boolean'], 'brand_ambassador_id' => ['nullable', 'string', 'max:26', 'required_if:use_brand_ambassador,true'],
        ]);
    }

    public function listBusinessesScheduledGenerations(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $rows = DB::table('scheduled_jobs')->where('business_id', $business->id)
            ->whereIn('job_type', ['ai_image_generation', 'ai_video_generation'])
            ->where('payload->requested_by', $request->user()->id)
            ->orderByDesc('id')->get();

        return ApiResponse::success($rows->map(fn ($job) => ['id' => (string) $job->id, 'type' => $job->job_type,
            'scheduled_at' => $job->scheduled_at, 'status' => $job->status, 'attempts' => (int) $job->attempts,
            'error' => $job->error_message, 'result_asset_id' => $job->reference_id,
            'prompt' => data_get(json_decode((string) $job->payload, true), 'prompt'), 'created_at' => $job->created_at])->values(), 'Scheduled generations loaded');
    }

    public function imageJobStatus(Request $request, string $business, string $job): Response
    {
        $row = DB::table('scheduled_jobs')->where('business_id', $request->attributes->get('business')->id)
            ->where('job_type', 'ai_image_generation')->where('id', $job)->first();
        $payload = $row ? json_decode($row->payload, true) : [];
        abort_unless($row && (int) ($payload['requested_by'] ?? 0) === (int) $request->user()->id, 404);

        return ApiResponse::success(['job_id' => (string) $row->id, 'status' => $row->status,
            'result' => $row->status === 'completed' ? ($payload['result'] ?? null) : null,
            'error_code' => $row->status === 'failed' ? ($payload['failure']['code'] ?? 'IMAGE_GENERATION_FAILED') : null,
            'message' => $row->status === 'failed'
                ? ($payload['failure']['message'] ?? ImageGenerationFailure::GENERIC_MESSAGE)
                : ($row->status === 'cancelled' ? 'Image generation was cancelled.' : null)]);
    }

    public function cancelBusinessesScheduledGeneration(Request $request, string $business, string $job): Response
    {
        $tenant = $request->attributes->get('business');
        $row = DB::table('scheduled_jobs')->where('id', $job)->where('business_id', $tenant->id)->where('status', 'pending')->first();
        abort_unless($row && (int) data_get(json_decode((string) $row->payload, true), 'requested_by') === (int) $request->user()->id, 404, 'Pending scheduled generation not found.');
        $payload = json_decode((string) $row->payload, true) ?: [];
        DB::transaction(function () use ($row, $payload) {
            $cancelled = DB::table('scheduled_jobs')->where('id', $row->id)->where('status', 'pending')
                ->update(['status' => 'cancelled', 'completed_at' => now(), 'updated_at' => now()]);
            abort_unless($cancelled, 409, 'This generation has already started. Refresh schedule history.');
            app(CreditReservationService::class)->release(isset($payload['credit_reservation_id']) ? (int) $payload['credit_reservation_id'] : null);
        });

        return ApiResponse::success(['id' => (string) $row->id, 'status' => 'cancelled'], 'Scheduled generation cancelled');
    }

    private function scheduleGeneration(Request $request, object $business, string $type, array $data): Response
    {
        $scheduledAt = Carbon::parse($data['scheduled_at'])
            ->timezone(config('app.timezone'));
        $frequency = $data['schedule_frequency'] ?? 'single';
        $hourly = $frequency === 'daily' && (int) ($data['schedule_interval_hours'] ?? 24) === 1;
        abort_if($frequency !== 'daily' && (int) ($data['schedule_interval_hours'] ?? 24) === 1, 422, 'Hourly repetition is available for Daily schedules only.');
        abort_if($frequency !== 'single' && blank($data['schedule_until'] ?? null), 422, 'Select an end date for recurring generation.');
        $until = filled($data['schedule_until'] ?? null)
            ? Carbon::parse($data['schedule_until'])->timezone(config('app.timezone'))
            : $scheduledAt->copy();
        abort_if($until->gt($scheduledAt->copy()->addYear()->endOfDay()), 422, 'Recurring generation range cannot exceed one year.');
        unset($data['scheduled_at'], $data['schedule_until'], $data['schedule_frequency']);
        $data['_auto_prompt'] = $type !== 'ai_video_generation';
        unset($data['auto_prompt']);
        $dates = [];
        $cursor = $scheduledAt->copy();
        $step = $frequency === 'weekly' ? 7 : 1;
        do {
            $dates[] = $cursor->copy();
            $hourly ? $cursor->addHour() : $cursor->addDays($step);
        } while ($frequency !== 'single' && $cursor->lte($until));
        abort_if(count($dates) > 9000, 422, 'Select a shorter generation date range.');
        $ids = DB::transaction(function () use ($dates, $business, $type, $data, $request, $frequency) {
            $ids = [];
            foreach ($dates as $runAt) {
                $ids[] = DB::table('scheduled_jobs')->insertGetId(['business_id' => $business->id, 'job_type' => $type,
                    'scheduled_at' => $runAt->format('Y-m-d H:i:s'), 'status' => 'pending', 'attempts' => 0,
                    'payload' => json_encode(array_merge($data, ['requested_by' => $request->user()->id, 'schedule_frequency' => $frequency])), 'created_at' => now(), 'updated_at' => now()]);
            }

            return $ids;
        });

        return ApiResponse::success(['scheduled_job_id' => (string) $ids[0], 'scheduled_job_ids' => array_map('strval', $ids), 'schedule_count' => count($ids), 'frequency' => $frequency, 'status' => 'scheduled', 'type' => $type, 'scheduled_at' => $scheduledAt->toIso8601String(), 'schedule_until' => $until->toIso8601String()], count($ids).' generation(s) scheduled', 202);
    }

    public function createBusinessesVideoPromptsEnhance(Request $request): Response
    {
        $this->normalizeAspectRatio($request);
        $data = $request->validate(['prompt' => ['required', 'string', 'max:20000'], 'aspect_ratio' => ['required', 'in:16:9,4:3,1:1,3:4,9:16,21:9,adaptive'], 'model_id' => ['nullable', 'integer', 'exists:ai_models,id'], 'branch_id' => ['nullable', 'string', 'max:26'], 'source_asset_id' => ['nullable', 'string', 'max:26']]);
        $business = $request->attributes->get('business');
        $data['branch_id'] = $this->scopedId('branches', $business->id, $data['branch_id'] ?? null, 'branch');
        $this->mediaTrainingGate->ensureEligible($business->id, $data['branch_id'], 'using AI prompts');

        return ApiResponse::success($this->marketingVideos->enhancePrompt($business, $request->user(), $data), 'Video prompt enhanced');
    }

    public function getBusinessesVideoGenerationConfiguration(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $configuration = $this->marketingVideos->configuration($business);
        $configuration['training_gate'] = $this->mediaTrainingGate->status($business->id);

        return ApiResponse::success($configuration, 'Video generation configuration loaded');
    }

    public function getBusinessesVideoGenerationStatus(Request $request, string $business, string $asset): Response
    {
        return ApiResponse::success($this->marketingVideos->peek($request->attributes->get('business'), $request->user(), $asset), 'Video generation status loaded');
    }

    public function listBusinessesGeneratedVideos(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $branchId = $this->scopedId('branches', $business->id, $request->input('branch_id'), 'branch');

        return ApiResponse::success($this->marketingVideos->list($business, $branchId, $request->boolean('include_pending')), 'Generated videos loaded');
    }

    public function getBusinessesGeneratedAssets(Request $request): Response
    {
        return $this->endpoints->execute($request, 156);
    }

    public function createBusinessesGeneratedImageAsset(Request $request): Response
    {
        $data = $request->validate([
            'media' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'title' => ['nullable', 'string', 'max:120'],
            'branch_id' => ['nullable', 'string', 'max:26'],
        ]);
        $business = $request->attributes->get('business');
        $branchId = $this->scopedId('branches', $business->id, $data['branch_id'] ?? null, 'branch');
        $file = $request->file('media');
        $dimensions = @getimagesize($file->getRealPath()) ?: [null, null];
        $width = $dimensions[0] ?? null;
        $height = $dimensions[1] ?? null;
        $model = DB::table('ai_models')->where('model_type', 'image')->where('is_active', true)->orderBy('id')->first()
            ?: DB::table('ai_models')->where('is_active', true)->orderBy('id')->first();
        abort_unless($model, 422, 'No active AI model is available to register this reference image.');
        $path = $file->store('generated-assets/'.$business->public_id.'/video-references', 'public');
        abort_unless($path, 500, 'Unable to store selected image.');
        $title = $data['title'] ?? 'Video reference image';
        $now = now();
        try {
            $asset = DB::transaction(function () use ($business, $branchId, $request, $model, $title, $path, $file, $width, $height, $now) {
                $projectId = DB::table('content_projects')->insertGetId([
                    'public_id' => (string) Str::ulid(),
                    'business_id' => $business->id,
                    'branch_id' => $branchId,
                    'created_by' => $request->user()->id,
                    'title' => $title,
                    'content_type' => 'image',
                    'purpose' => 'video_reference_upload',
                    'status' => 'completed',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $generationId = DB::table('ai_generations')->insertGetId([
                    'public_id' => (string) Str::ulid(),
                    'business_id' => $business->id,
                    'branch_id' => $branchId,
                    'user_id' => $request->user()->id,
                    'provider_id' => $model->provider_id,
                    'model_id' => $model->id,
                    'generation_type' => 'uploaded_video_reference',
                    'prompt_hash' => hash('sha256', $title.'|'.$path),
                    'credits_charged' => 0,
                    'status' => 'completed',
                    'request_metadata' => json_encode(['title' => $title, 'source' => 'phone_gallery']),
                    'response_metadata' => json_encode(['file_path' => $path]),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $promptId = DB::table('content_prompts')->insertGetId([
                    'content_project_id' => $projectId,
                    'prompt_type' => 'uploaded_video_reference',
                    'prompt' => $title,
                    'parameters' => json_encode(['source' => 'phone_gallery']),
                    'ai_generation_id' => $generationId,
                    'created_by' => $request->user()->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $publicId = (string) Str::ulid();
                DB::table('generated_assets')->insert([
                    'public_id' => $publicId,
                    'business_id' => $business->id,
                    'content_project_id' => $projectId,
                    'content_prompt_id' => $promptId,
                    'asset_type' => 'image',
                    'provider_id' => $model->provider_id,
                    'model_id' => $model->id,
                    'file_path' => $path,
                    'thumbnail_path' => $path,
                    'mime_type' => (string) $file->getMimeType(),
                    'width' => $width,
                    'height' => $height,
                    'file_size' => $file->getSize(),
                    'status' => 'ready',
                    'ai_generation_id' => $generationId,
                    'metadata' => json_encode(['source' => 'phone_gallery', 'purpose' => 'video_reference']),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                return ['public_id' => $publicId, 'title' => $title, 'path' => $path, 'width' => $width, 'height' => $height, 'mime_type' => (string) $file->getMimeType(), 'file_size' => (int) $file->getSize()];
            });
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($path);
            throw $exception;
        }
        $url = $this->generatedAssetUrl($asset['path']);

        return ApiResponse::success([
            'public_id' => $asset['public_id'],
            'image_url' => $url,
            'thumbnail_url' => $url,
            'title' => $asset['title'],
            'mime_type' => $asset['mime_type'],
            'width' => $asset['width'],
            'height' => $asset['height'],
            'file_size' => $asset['file_size'],
            'branch_id' => $branchId,
            'credits_charged' => 0,
            'aspect_ratio' => null,
            'generated_at' => $now->toIso8601String(),
        ], 'Image uploaded for video reference', 201);
    }

    public function listBusinessesGeneratedImages(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $branchId = $this->scopedId('branches', $business->id, $request->input('branch_id'), 'branch');
        $limit = max(1, min(100, $request->integer('limit', 30)));

        // Video inputs share image storage but are not image-generation outputs.
        // Keep legacy outputs without classification and do not hide an actual
        // generated image merely because a video later uses it as a reference.
        $library = DB::table('generated_assets as assets')
            ->join('content_projects as projects', 'projects.id', '=', 'assets.content_project_id')
            ->leftJoin('content_prompts as prompts', 'prompts.id', '=', 'assets.content_prompt_id')
            ->leftJoin('ai_models as models', 'models.id', '=', 'assets.model_id')
            ->leftJoin('ai_generations as generations', 'generations.id', '=', 'assets.ai_generation_id')
            ->where('assets.business_id', $business->id)->where('assets.asset_type', 'image')
            ->where('assets.status', 'ready')
            ->where(fn ($q) => $q->whereNull('projects.purpose')->orWhereNotIn('projects.purpose', ['video_reference_upload', 'video_reference']))
            ->where(fn ($q) => $q->whereNull('generations.generation_type')->orWhere('generations.generation_type', '!=', 'uploaded_video_reference'))
            ->where(fn ($q) => $q->whereNull('assets.metadata->purpose')->orWhere('assets.metadata->purpose', '!=', 'video_reference'))
            ->when($branchId, fn ($query) => $query->where('projects.branch_id', $branchId));

        // Older provider calls could leave a database row marked ready even when
        // persisting the downloaded image failed. Reconcile those rows before
        // paginating so clients never receive broken thumbnails or a wrong total.
        (clone $library)
            ->whereNotNull('assets.file_path')
            ->select(['assets.id', 'assets.file_path'])
            ->orderBy('assets.id')
            ->chunkById(100, function ($assets) {
                $missingIds = collect($assets)
                    ->filter(fn ($asset) => ! str_starts_with((string) $asset->file_path, 'http')
                        && ! Storage::disk('public')->exists($asset->file_path))
                    ->pluck('id');

                if ($missingIds->isNotEmpty()) {
                    DB::table('generated_assets')->whereIn('id', $missingIds)->update(['status' => 'failed']);
                }
            }, 'assets.id', 'id');

        $rows = $library
            ->orderByDesc('assets.id')
            ->select(['assets.public_id', 'assets.file_path', 'assets.thumbnail_path', 'assets.mime_type',
                'assets.width', 'assets.height', 'assets.file_size', 'assets.metadata', 'assets.created_at',
                'projects.title', 'projects.branch_id', 'prompts.prompt', 'models.name as model_name',
                'generations.credits_charged', 'generations.created_at as generated_at'])
            ->paginate($limit);

        $data = collect($rows->items())->map(function ($asset) {
            $url = $this->generatedAssetUrl($asset->file_path);
            $thumbnail = $asset->thumbnail_path
                ? $this->generatedAssetUrl($asset->thumbnail_path)
                : $url;

            return [
                'public_id' => $asset->public_id, 'image_url' => $url, 'thumbnail_url' => $thumbnail,
                'title' => $asset->title, 'prompt' => $asset->prompt, 'model_name' => $asset->model_name,
                'mime_type' => $asset->mime_type, 'width' => $asset->width, 'height' => $asset->height,
                'file_size' => (int) $asset->file_size, 'branch_id' => $asset->branch_id,
                'credits_charged' => (int) $asset->credits_charged,
                'aspect_ratio' => data_get(json_decode($asset->metadata ?: '[]', true), 'aspect_ratio'),
                'generated_at' => $asset->created_at ?: $asset->generated_at,
            ];
        })->values();

        return ApiResponse::success($data, 'Generated images loaded', 200, ['pagination' => [
            'current_page' => $rows->currentPage(), 'last_page' => $rows->lastPage(),
            'total' => $rows->total(), 'per_page' => $rows->perPage(),
        ]]);
    }

    public function listBusinessesCreativeCollections(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $mediaType = $request->validate(['media_type' => ['nullable', 'in:image,video']])['media_type'] ?? null;
        $branchId = $this->scopedId('branches', $business->id, $request->input('branch_id'), 'branch');
        $branch = $branchId ? DB::table('branches')->where('id', $branchId)->first() : null;

        $rows = DB::table('creative_collections')->where('status', 'active')
            ->when($mediaType, fn ($query) => $query->where('media_type', $mediaType))
            ->orderBy('sort_order')->orderByDesc('id')->get();

        return ApiResponse::success($rows->map(function ($item) use ($business, $branch, $request) {
            $replacements = [
                '{{business_name}}' => $business->name,
                '{{business_description}}' => $business->description ?: $business->name,
                '{{branch_name}}' => $branch?->name ?: 'all business locations',
                '{{currency}}' => $business->currency_code ?: 'INR',
                '{{user_name}}' => $request->user()->name,
                '{{user_email}}' => $request->user()->email ?: '',
            ];
            $adaptivePrompt = strtr($item->adaptive_prompt_template, $replacements);

            return [
                'id' => $item->public_id,
                'media_type' => $item->media_type,
                'title' => $item->title,
                'description' => $item->description,
                'media_url' => $this->generatedAssetUrl($item->media_path),
                'thumbnail_url' => $this->generatedAssetUrl($item->thumbnail_path ?: $item->media_path),
                'original_prompt' => $item->original_prompt,
                'adaptive_prompt' => $adaptivePrompt,
                'adaptive_prompt_template' => $item->adaptive_prompt_template,
                'aspect_ratio' => $item->aspect_ratio,
            ];
        })->values(), 'Creative collection loaded');
    }

    public function createAdminCreativeCollection(Request $request): Response
    {
        abort_unless(in_array($request->user()?->platform_role, ['super_admin', 'platform_admin'], true), 403);
        $data = $request->validate([
            'media_type' => ['required', 'in:image,video'],
            'title' => ['required', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:2000'],
            'media' => ['required', 'file', 'max:102400'],
            'thumbnail' => ['nullable', 'image', 'max:10240'],
            'original_prompt' => ['required', 'string', 'max:12000'],
            'adaptive_prompt_template' => ['required', 'string', 'max:12000'],
            'aspect_ratio' => ['nullable', 'in:1:1,16:9,9:16'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ]);
        $mime = (string) $request->file('media')->getMimeType();
        abort_unless(str_starts_with($mime, $data['media_type'].'/'), 422, 'Uploaded media does not match the selected collection type.');
        $mediaPath = $request->file('media')->store('creative-collections/'.$data['media_type'], 'public');
        $thumbnailPath = $request->file('thumbnail')?->store('creative-collections/thumbnails', 'public');
        $publicId = (string) Str::ulid();
        DB::table('creative_collections')->insert([
            'public_id' => $publicId,
            'media_type' => $data['media_type'],
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'media_path' => $mediaPath,
            'thumbnail_path' => $thumbnailPath,
            'original_prompt' => $data['original_prompt'],
            'adaptive_prompt_template' => $data['adaptive_prompt_template'],
            'aspect_ratio' => $data['aspect_ratio'] ?? null,
            'sort_order' => $data['sort_order'] ?? 0,
            'status' => 'active',
            'uploaded_by' => $request->user()->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return ApiResponse::success(['id' => $publicId], 'Creative collection item published', 201);
    }

    private function generatedAssetUrl(?string $path): string
    {
        if (str_starts_with((string) $path, 'http')) {
            return (string) $path;
        }

        $storageUrl = Storage::disk('public')->url((string) $path);

        return str_starts_with($storageUrl, 'http') ? $storageUrl : url($storageUrl);
    }

    public function deleteBusinessesGeneratedAssets(Request $request): Response
    {
        return $this->endpoints->execute($request, 157);
    }

    public function getBusinessesBrandKits(Request $request): Response
    {
        return $this->endpoints->execute($request, 158);
    }

    public function createBusinessesBrandKits(Request $request): Response
    {
        return $this->endpoints->execute($request, 159);
    }

    public function getBusinessesSocialAccounts(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $rows = DB::table('social_accounts')->where('business_id', $business->id)
            ->when($request->filled('provider'), fn ($q) => $q->where('provider', $request->input('provider')))
            ->orderByDesc('connected_at')->get();

        return ApiResponse::success($rows->map(function ($row) {
            $metadata = json_decode($row->metadata ?: '[]', true) ?: [];

            return [
                'public_id' => $row->public_id, 'provider' => $row->provider,
                'provider_account_id' => $row->provider_account_id, 'account_name' => $row->account_name,
                'account_type' => $row->account_type, 'status' => $row->status,
                'connected_at' => $row->connected_at, 'token_expires_at' => $row->token_expires_at,
                'last_synced_at' => $row->last_synced_at, 'pages' => $metadata['pages'] ?? [],
                'ad_account_count' => DB::table('ad_accounts')->where('social_account_id', $row->id)->where('status', 'active')->count(),
            ];
        })->values(), 'Connected social accounts loaded');
    }
}
