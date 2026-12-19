<?php

namespace App\Services\AI;

use App\Jobs\PollVideoGeneration;
use App\Models\AiGeneration;
use App\Models\AiGenerationAudit;
use App\Models\AiModel;
use App\Models\ContentProject;
use App\Models\ContentPrompt;
use App\Models\CreditRateCard;
use App\Models\GeneratedAsset;
use App\Services\AI\Video\VideoOutputVerifier;
use App\Services\AI\Video\VideoProviderManager;
use App\Services\Billing\CreditLedgerService;
use App\Services\Billing\CreditReservationService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class MarketingVideoService
{
    public const UNAVAILABLE = 'Video making is not available right now. No credits will be used. Please try again later.';

    public function __construct(
        private readonly CreditLedgerService $credits,
        private readonly CreditReservationService $reservations,
        private readonly VideoProviderManager $videoProviders,
        private readonly MarketingImageService $marketingImages,
        private readonly ContentSafetyService $safety,
    ) {}

    /**
     * The aspect ratios a model offers, spelled the way requests send them ("Adaptive " becomes "adaptive").
     * A model saved without ratios can still make the two every model supports. Seedance always offers
     * Adaptive, because APIMart needs it whenever a start or end frame drives the video.
     */
    private function ratios(AiModel $model): array
    {
        $ratios = array_values(array_unique(array_filter(array_map(fn ($ratio) => self::ratio($ratio), (array) data_get($model->settings, 'ratios', []))))) ?: ['16:9', '9:16'];
        if (self::framesNeedAdaptive($model) && ! in_array('adaptive', $ratios, true)) {
            $ratios[] = 'adaptive';
        }

        return $ratios;
    }

    /** One aspect ratio as requests send it: trimmed, lower case. */
    public static function ratio(mixed $ratio): string
    {
        return is_scalar($ratio) ? strtolower(trim((string) $ratio)) : '';
    }

    /** Seedance on APIMart: a start or end frame works only with Adaptive (the image's own shape). Same test as the APIMart adapter. */
    public static function framesNeedAdaptive(AiModel $model): bool
    {
        return data_get($model->settings, 'payload_family') === 'seedance' || str_contains(strtolower((string) $model->code), 'seedance');
    }

    public function configuration($business): array
    {
        $modelOrder = ['seedance25', 'seedance25flash', 'seedance20', 'omni', 'veo', 'kling4', 'kling', 'grok', 'minimax', 'wan', 'pixverse', 'vidu', 'muse'];
        $models = AiModel::with('provider')
            ->whereHas('provider', fn ($query) => $query->where('code', 'apimart')->where('is_active', true))
            ->where('model_type', 'video')
            ->where('is_active', true)
            ->get()
            ->sortBy(fn ($model) => ($position = array_search(data_get($model->settings, 'credential_key'), $modelOrder, true)) === false ? PHP_INT_MAX : $position)
            ->filter(fn ($m) => $this->videoProviders->supports($m) && $this->videoRate($m) !== null)
            ->map(function ($m) {
                $durations = data_get($m->settings, 'durations');
                if (! is_array($durations) || $durations === []) {
                    $durations = str_contains(strtolower($m->code), 'veo') ? [8] : range((int) data_get($m->settings, 'duration_min', 4), (int) data_get($m->settings, 'duration_max', 8));
                }
                $durationByResolution = data_get($m->settings, 'duration_by_resolution', []);
                if (! is_array($durationByResolution)) {
                    $durationByResolution = [];
                }

                return ['id' => $m->id, 'code' => $m->code, 'name' => $m->name, 'provider' => $m->provider->code, 'available' => $this->videoProviders->configured($m), 'credits' => $this->videoRate($m), 'estimated_seconds' => max(60, (int) data_get($m->settings, 'estimated_seconds', 180)), 'capabilities' => ['modes' => data_get($m->settings, 'modes', ['start_end', 'any_frame']), 'ratios' => $this->ratios($m), 'frames_need_adaptive' => self::framesNeedAdaptive($m), 'resolutions' => data_get($m->settings, 'resolutions', ['720p']), 'durations' => $durations, 'auto_duration' => (bool) data_get($m->settings, 'auto_duration', false), 'reference_counts' => data_get($m->settings, 'reference_counts'), 'audio_control' => data_get($m->settings, 'audio_control', 'native'), 'camera_control' => 'prompt', 'duration_by_resolution' => (object) $durationByResolution, 'duration_min' => min($durations), 'duration_max' => max($durations), 'audio' => true, 'native_audio' => (bool) data_get($m->settings, 'generate_audio', false), 'branded_delivery' => true, 'camera_motions' => ['from_prompt', '360_orbit', 'fpv_first_person', 'micro_zoom', 'cyber_rain', 'volumetric_layers'], 'max_references' => (int) data_get($m->settings, 'max_references', 3)]];
            })->values();
        try {
            $promptCredits = $this->marketingImages->promptGenerationCredits($business);
        } catch (\Throwable) {
            $promptCredits = null;
        }
        $ambassadors = DB::table('brand_ambassador_subscriptions as subscriptions')->join('brand_ambassadors as ambassadors', 'ambassadors.id', '=', 'subscriptions.brand_ambassador_id')
            ->where('subscriptions.business_id', $business->id)->where('subscriptions.status', 'active')->where('subscriptions.current_period_end', '>', now())
            ->get(['ambassadors.public_id', 'ambassadors.name', 'ambassadors.image_url'])->map(fn ($row) => (array) $row)->values();

        $preferred = config('services.apimart.video_model');
        $defaultModel = $models->first(fn ($model) => $model['available'] && $model['code'] === $preferred)
            ?: $models->first(fn ($model) => $model['available'] && data_get($model, 'capabilities.native_audio'))
            ?: $models->firstWhere('available', true);

        return ['models' => $models, 'default_model_id' => $defaultModel['id'] ?? null, 'unavailable_message' => $defaultModel ? null : self::UNAVAILABLE, 'aspect_ratios' => ['16:9', '4:3', '1:1', '3:4', '9:16', '21:9', 'adaptive'], 'owned_brand_ambassadors' => $ambassadors, 'prompt_generation_credits' => $promptCredits, 'wallet_balance' => max(0, (int) DB::table('credit_wallets')->where('business_id', $business->id)->value('balance') - (int) DB::table('credit_wallets')->where('business_id', $business->id)->value('reserved_balance'))];
    }

    /** A model without a provider key on this server cannot make a video, so nothing may be quoted or charged for it. */
    public function ensureAvailable(AiModel|int $model): void
    {
        $model = $model instanceof AiModel ? $model : AiModel::with('provider')->find($model);
        if (! $model || ! $this->videoProviders->configured($model)) {
            throw ValidationException::withMessages(['model_id' => self::UNAVAILABLE]);
        }
    }

    public function creditsForModel(AiModel|int $model): ?int
    {
        $model = $model instanceof AiModel ? $model : AiModel::find($model);

        return $model ? $this->videoRate($model) : null;
    }

    public function enhancePrompt($business, $user, array $input): array
    {
        $this->safety->assertMediaPrompt((string) ($input['prompt'] ?? ''), 'video');
        if (filled($input['model_id'] ?? null)) {
            $input['video_model_name'] = AiModel::whereKey($input['model_id'])->where('model_type', 'video')->where('is_active', true)->value('name');
        }

        return $this->marketingImages->enhanceVideoPrompt($business, $user, $input);
    }

    public function start($business, $user, array $input): array
    {
        $this->safety->assertMediaPrompt((string) ($input['prompt'] ?? ''), 'video');
        $model = AiModel::with('provider')->whereKey($input['model_id'])->where('model_type', 'video')->where('is_active', true)->firstOrFail();
        $this->ensureAvailable($model);
        $cost = $this->videoRate($model);
        if ($cost === null) {
            throw new RuntimeException('Selected video model has no configured credit rate.');
        }
        $this->credits->assertAvailable($business->id, $cost);
        $source = filled($input['source_asset_id'] ?? null) ? GeneratedAsset::where('business_id', $business->id)->where('public_id', $input['source_asset_id'])->where('asset_type', 'image')->where('status', 'ready')->firstOrFail() : null;
        $originalPrompt = (string) $input['prompt'];
        $duration = (int) ($input['duration_seconds'] ?? data_get($model->settings, 'duration_default', data_get($model->settings, 'durations.0', 8)));
        $allowedResolutions = (array) data_get($model->settings, 'resolutions', ['720p']);
        $resolution = strtolower((string) ($input['resolution'] ?? (in_array('720p', $allowedResolutions, true) ? '720p' : $allowedResolutions[0])));
        $requestedAspectRatio = self::ratio($input['aspect_ratio'] ?? '16:9') ?: '16:9';
        $supportedRatios = $this->ratios($model);
        if (! in_array($requestedAspectRatio, $supportedRatios, true)) {
            throw ValidationException::withMessages(['aspect_ratio' => 'Selected aspect ratio is not supported by this model.']);
        }
        $providerAspectRatio = $requestedAspectRatio;
        $allowedModes = (array) data_get($model->settings, 'modes', ['standard']);
        $inputMode = (string) ($input['input_mode'] ?? 'standard');
        if (! in_array($resolution, $allowedResolutions, true)) {
            throw new RuntimeException('Selected resolution is not supported by this video model.');
        }
        if (! in_array($inputMode, $allowedModes, true)) {
            throw new RuntimeException('Selected reference mode is not supported by this video model.');
        }
        $input['generate_audio'] = (bool) ($input['generate_audio'] ?? true);
        $allowedDurations = (array) data_get($model->settings, 'duration_by_resolution.'.$resolution,
            data_get($model->settings, 'durations', [8]));
        if (! in_array($duration, array_map('intval', $allowedDurations), true) && ! ($duration === -1 && data_get($model->settings, 'auto_duration', false))) {
            throw ValidationException::withMessages(['duration_seconds' => 'This model supports '.implode(', ', $allowedDurations).' seconds. Select a supported duration.']);
        }
        if (! in_array($providerAspectRatio, $this->ratios($model), true)) {
            throw ValidationException::withMessages(['aspect_ratio' => 'This model does not support the selected aspect ratio.']);
        }
        $cameraMotion = (string) ($input['camera_motion'] ?? 'from_prompt');
        if (! array_key_exists($cameraMotion, $this->cameraMotionLabels())) {
            throw new RuntimeException('Selected camera motion is not supported.');
        }
        if (data_get($model->settings, 'camera_control') === 'prompt' && $cameraMotion !== 'from_prompt') {
            throw ValidationException::withMessages(['camera_motion' => 'Include camera directions in your prompt and select From prompt. This model has no separate camera-angle parameter.']);
        }
        $referenceCount = count(array_unique(array_filter((array) ($input['reference_asset_ids'] ?? []))));
        $allowedReferenceCounts = data_get($model->settings, 'reference_counts');
        if ($referenceCount > (int) data_get($model->settings, 'max_references', 3)) {
            throw new RuntimeException('Selected video model supports up to '.(int) data_get($model->settings, 'max_references', 3).' reference images.');
        }
        $input['duration_seconds'] = $duration;
        $input['resolution'] = $resolution;
        $input['input_mode'] = $inputMode;
        $input['camera_motion'] = $cameraMotion;
        $input['aspect_ratio'] = $input['requested_aspect_ratio'] = $requestedAspectRatio;
        $input['provider_aspect_ratio'] = $providerAspectRatio;
        if (($model->provider->code === 'minimax' || data_get($model->settings, 'payload_family') === 'minimax') && mb_strlen($originalPrompt) > 2000) {
            throw new RuntimeException('Please keep the MiniMax prompt within 2000 characters.');
        }
        // Send exactly the user's prompt; do not append hidden production text.
        $prompt = $originalPrompt;
        $this->safety->assertMediaPrompt($prompt, 'video');
        $input = array_merge($input, [
            'prompt' => $prompt,
            'original_prompt' => $originalPrompt,
            'enhanced_prompt' => $prompt,
            'submitted_prompt' => $prompt,
            'enhancement_strength' => 0,
            'locked_elements' => [],
            'selected_style' => 'as_entered',
            'enhancer_version' => 'prompt_passthrough_v1',
            'validator_version' => 'prompt_validator_v1',
        ]);
        $instance = ['prompt' => $prompt];
        $referenceIds = array_values(array_unique(array_filter($input['reference_asset_ids'] ?? [])));
        $references = $referenceIds
            ? GeneratedAsset::where('business_id', $business->id)->where('asset_type', 'image')->where('status', 'ready')
                ->whereIn('public_id', $referenceIds)->get()->keyBy('public_id')
            : collect();
        if ($references->count() !== count($referenceIds)) {
            throw ValidationException::withMessages(['reference_asset_ids' => 'One or more references are unavailable in this business.']);
        }
        $hasAmbassador = ($input['use_brand_ambassador'] ?? false) && filled($input['brand_ambassador_id'] ?? null);
        if ($hasAmbassador && ! in_array('any_frame', $allowedModes, true)) {
            throw ValidationException::withMessages(['input_mode' => 'Choose a model with image references to use a Brand Ambassador.']);
        }
        if ($hasAmbassador && $inputMode === 'start_end') {
            throw ValidationException::withMessages(['input_mode' => 'Use reference mode to include a Brand Ambassador with product images.']);
        }
        // Product and ambassador are independent references, not ending frames.
        if ($hasAmbassador || $inputMode === 'any_frame') {
            $allIds = array_values(array_unique(array_merge($source ? [$source->public_id] : [], $referenceIds)));
            $allImages = collect($allIds)->map(function ($id) use ($source, $references) {
                return ['image' => $this->inlineImage($source?->public_id === $id ? $source : $references[$id]), 'referenceType' => 'asset'];
            })->all();
            if ($hasAmbassador) {
                $allImages[] = ['image' => $this->ambassadorImage($business->id, (int) $input['brand_ambassador_id']), 'referenceType' => 'asset'];
            }
            if (count($allImages) > (int) data_get($model->settings, 'max_references', 3)) {
                throw ValidationException::withMessages(['reference_asset_ids' => 'The reference limit includes the product and Brand Ambassador. Remove an image and try again.']);
            }
            $instance['referenceImages'] = $allImages;
            $inputMode = $input['input_mode'] = 'any_frame';
        } else {
            if ($inputMode === 'standard' && $referenceIds !== []) {
                throw ValidationException::withMessages(['input_mode' => 'Select image reference mode to use additional reference images.']);
            }
            if ($source) {
                $instance['image'] = $this->inlineImage($source);
            }
            if ($inputMode === 'start_end') {
                $frames = array_values(array_unique(array_merge($source ? [$source->public_id] : [], $referenceIds)));
                if (count($frames) !== 2) {
                    throw ValidationException::withMessages(['reference_asset_ids' => 'Select exactly one start frame and one end frame.']);
                }
                $instance['image'] = $this->inlineImage($source?->public_id === $frames[0] ? $source : $references[$frames[0]]);
                $instance['lastFrame'] = $this->inlineImage($references[$frames[1]]);
            }
        }
        $totalImages = count($instance['referenceImages'] ?? []) + (isset($instance['image']) ? 1 : 0) + (isset($instance['lastFrame']) ? 1 : 0);
        if (is_array($allowedReferenceCounts) && ! in_array($totalImages, $allowedReferenceCounts, true)) {
            throw ValidationException::withMessages(['reference_asset_ids' => 'This model accepts 1 or 3 images, not 2. Product and Brand Ambassador count toward this total.']);
        }
        if (isset($instance['image']) && self::framesNeedAdaptive($model) && $requestedAspectRatio !== 'adaptive') {
            throw ValidationException::withMessages(['aspect_ratio' => 'Seedance uses the image\'s own shape for start and end frames. Select Adaptive, or Any-frame references for a fixed ratio.']);
        }
        $input['verify_output'] = true;
        $input['display_model_name'] = $model->name;
        $input['verify_resolution'] = data_get($model->settings, 'verify_resolution', false)
            || data_get($model->settings, 'contract_revision') === '2026-09-13';
        app(VideoOutputVerifier::class)->assertAvailable($input['generate_audio']);
        $input['prompt'] = $prompt;
        $generation = AiGeneration::create(['public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'branch_id' => $input['branch_id'] ?? null, 'user_id' => $user->id, 'provider_id' => $model->provider_id, 'model_id' => $model->id, 'generation_type' => 'marketing_video', 'prompt_hash' => hash('sha256', $prompt), 'status' => 'processing', 'request_metadata' => $input]);
        try {
            $provider = $this->videoProviders->adapter($model);
            $response = $provider->start($model, $instance, ['aspectRatio' => $providerAspectRatio, 'resolution' => $resolution, 'durationSeconds' => $duration, 'inputMode' => $inputMode, 'sampleCount' => 1, 'generateAudio' => (bool) $input['generate_audio']]);
        } catch (\Throwable $error) {
            $generation->update(['status' => 'failed', 'error_code' => class_basename($error), 'response_metadata' => ['message' => $error->getMessage()]]);
            $this->reservations->release(isset($input['credit_reservation_id']) ? (int) $input['credit_reservation_id'] : null);
            throw $error;
        }
        $operation = $response['operation'] ?? null;
        if (! is_string($operation) || $operation === '') {
            $generation->update(['status' => 'failed', 'error_code' => 'MissingOperation', 'response_metadata' => ['provider_response' => $response['raw'] ?? $response]]);
            $this->reservations->release(isset($input['credit_reservation_id']) ? (int) $input['credit_reservation_id'] : null);
            throw new RuntimeException('Video provider returned no operation identifier.');
        }
        AiGenerationAudit::where('ai_generation_id', $generation->id)
            ->whereNull('started_at')
            ->update(['started_at' => now(), 'updated_at' => now()]);
        $generation->update(['response_metadata' => ['operation' => $operation, 'credits' => $cost, 'provider_response' => $response['raw'] ?? $response]]);
        $result = DB::transaction(function () use ($business, $user, $input, $model, $source, $prompt, $operation, $cost, $generation) {
            $project = ContentProject::create(['public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'branch_id' => $input['branch_id'] ?? null, 'created_by' => $user->id, 'title' => 'AI marketing video', 'content_type' => 'video', 'purpose' => 'marketing', 'status' => 'processing']);
            $contentPrompt = ContentPrompt::create(['content_project_id' => $project->id, 'prompt_type' => 'video_generation', 'prompt' => $prompt, 'negative_prompt' => 'identity drift, product geometry changes, duplicate limbs or objects, flicker, teleporting, unstable camera, warped logos, unreadable text, unexpected cuts', 'parameters' => ['aspect_ratio' => $input['provider_aspect_ratio'] ?? $input['aspect_ratio'], 'requested_aspect_ratio' => $input['requested_aspect_ratio'] ?? $input['aspect_ratio'], 'camera_motion' => $input['camera_motion'] ?? null, 'resolution' => $input['resolution'] ?? '720p', 'duration_seconds' => $input['duration_seconds'] ?? 8, 'generate_audio' => (bool) ($input['generate_audio'] ?? false), 'input_mode' => $input['input_mode'] ?? 'standard', 'reference_asset_ids' => $input['reference_asset_ids'] ?? [], 'source_asset_id' => $source?->public_id, 'original_prompt' => $input['original_prompt'], 'enhanced_prompt' => $input['enhanced_prompt'], 'submitted_prompt' => $input['submitted_prompt'], 'selected_style' => $input['selected_style'], 'enhancement_strength' => $input['enhancement_strength'], 'enhancer_version' => $input['enhancer_version'], 'validator_version' => $input['validator_version']], 'ai_generation_id' => $generation->id, 'created_by' => $user->id]);
            $asset = GeneratedAsset::create(['public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'content_project_id' => $project->id, 'content_prompt_id' => $contentPrompt->id, 'asset_type' => 'video', 'provider_id' => $model->provider_id, 'model_id' => $model->id, 'status' => 'processing', 'duration_seconds' => $input['duration_seconds'] ?? 8, 'ai_generation_id' => $generation->id, 'metadata' => ['operation' => $operation, 'aspect_ratio' => $input['provider_aspect_ratio'] ?? $input['aspect_ratio'], 'requested_aspect_ratio' => $input['requested_aspect_ratio'] ?? $input['aspect_ratio'], 'camera_motion' => $input['camera_motion'] ?? null, 'resolution' => $input['resolution'] ?? '720p', 'credits' => $cost, 'style' => $input['selected_style'], 'enhancement_strength' => $input['enhancement_strength']]]);

            return $this->resource($asset->fresh(), $model->name);
        });
        PollVideoGeneration::dispatch($result['asset_id'])->delay(now()->addSeconds(10));

        return $result;
    }

    public function peek($business, $user, string $id): array
    {
        $asset = GeneratedAsset::with(['aiGeneration.audit', 'contentProject', 'contentPrompt', 'model'])
            ->where('business_id', $business->id)->where('public_id', $id)->where('asset_type', 'video')
            ->whereHas('aiGeneration', fn ($query) => $query->where('user_id', $user->id))->firstOrFail();

        return $this->resource($asset);
    }

    public function status($business, $user, string $id): array
    {
        $asset = GeneratedAsset::with(['aiGeneration.audit', 'contentProject', 'contentPrompt', 'model'])->where('business_id', $business->id)->where('public_id', $id)->where('asset_type', 'video')->firstOrFail();
        if ($asset->status !== 'processing') {
            return $this->resource($asset);
        }
        $meta = $asset->metadata ?: [];
        $provider = $this->videoProviders->adapter($asset->model);
        $response = $provider->status($asset->model, (string) $meta['operation']);
        if (! $response['done']) {
            return $this->resource($asset);
        }
        if ($response['error']) {
            $this->reservations->release((int) data_get($asset->aiGeneration->request_metadata, 'credit_reservation_id'));
            $asset->aiGeneration->update(['status' => 'failed', 'error_code' => 'ProviderFailed', 'response_metadata' => $response['raw'] ?? $response]);
            $asset->contentProject->update(['status' => 'failed']);
            $asset->update(['status' => 'failed', 'metadata' => array_merge($meta, ['error' => $response['error']])]);

            return $this->resource($asset->fresh());
        }
        $uri = $response['video_url'] ?? null;
        if (! is_string($uri) || $uri === '') {
            throw new RuntimeException('Video provider completed without a downloadable video.');
        }
        $lock = Cache::lock('video-finalize:'.$asset->id, 300);
        if (! $lock->get()) {
            return $this->resource($asset->fresh(['aiGeneration.audit', 'contentPrompt', 'model']));
        }
        try {
            $asset->refresh();
            if ($asset->status !== 'processing') {
                return $this->resource($asset->load(['aiGeneration.audit', 'contentPrompt', 'model']));
            }
            $bytes = $provider->download($asset->model, $uri);
            $originalHash = hash('sha256', $bytes);
            $audioRemoved = false;
            if (data_get($asset->aiGeneration->request_metadata, 'verify_output', false)) {
                try {
                    $verified = app(VideoOutputVerifier::class)->verify(
                        $bytes, (int) $asset->duration_seconds,
                        (string) data_get($asset->metadata, 'aspect_ratio', 'adaptive'),
                        (bool) data_get($asset->aiGeneration->request_metadata, 'generate_audio', true),
                        data_get($asset->aiGeneration->request_metadata, 'verify_resolution') ? (string) data_get($asset->metadata, 'resolution') : null,
                    );
                } catch (RuntimeException $error) {
                    $this->reservations->release((int) data_get($asset->aiGeneration->request_metadata, 'credit_reservation_id'));
                    $asset->aiGeneration->update(['status' => 'failed', 'error_code' => 'OutputVerificationFailed']);
                    $asset->contentProject->update(['status' => 'failed']);
                    $asset->update(['status' => 'failed', 'metadata' => array_merge($meta, ['error' => $error->getMessage()])]);

                    return $this->resource($asset->fresh(['aiGeneration', 'contentPrompt', 'model']));
                }
                $audioRemoved = $verified['audio_removed'];
                if ($audioRemoved) {
                    $originalPath = 'original-videos/'.$business->public_id.'/'.$asset->public_id.'.mp4';
                    if (! Storage::disk('local')->put($originalPath, $bytes)) {
                        throw new RuntimeException('Original video could not be preserved.');
                    }
                    $meta['original_private_path'] = $originalPath;
                }
                $bytes = $verified['bytes'];
                $meta['actual_duration_seconds'] = $verified['duration_seconds'];
                $asset->width = $verified['width'];
                $asset->height = $verified['height'];
            }
            // Never add logos, music, crops or timeline edits. Only an explicit
            // Audio OFF request permits audio-track removal.
            $meta = array_merge($meta, [
                'branding_applied' => false,
                'fallback_audio_applied' => false,
                'original_preserved' => ! $audioRemoved,
                'original_sha256' => $originalHash,
                'audio_removed' => $audioRemoved,
                'output_pipeline' => $audioRemoved ? 'provider_silent_v1' : 'provider_original_v1',
            ]);
            $path = 'generated-assets/'.$business->public_id.'/'.Str::ulid().'.mp4';
            if (! Storage::disk('public')->put($path, $bytes)) {
                throw new RuntimeException('Generated video could not be saved.');
            }
            $poster = $this->poster($asset, $business->name);
            DB::transaction(function () use ($asset, $business, $user, $meta, $path, $poster, $bytes, $response) {
                $generation = $asset->aiGeneration;
                $cost = (int) ($meta['credits'] ?? 80);
                $reservationId = (int) data_get($generation->request_metadata, 'credit_reservation_id');
                $transaction = $reservationId ? $this->reservations->consume($reservationId, $cost, $generation->branch_id, $user->id, 'ai_video_generation', 'ai_generation', $generation->public_id, 'AI marketing video generation') : $this->credits->debit($business->id, $generation->branch_id, $user->id, $cost, 'ai_video_generation', 'ai_generation', $generation->public_id, 'AI marketing video generation');
                $generation->update(['status' => 'completed', 'credits_charged' => $cost, 'response_metadata' => $response]);
                $asset->contentProject->update(['status' => 'completed']);
                $asset->update(['status' => 'ready', 'file_path' => $path, 'thumbnail_path' => $poster, 'mime_type' => 'video/mp4', 'file_size' => strlen($bytes), 'credit_transaction_id' => $transaction, 'metadata' => $meta]);
            });

            return $this->resource($asset->fresh(['aiGeneration.audit', 'contentPrompt', 'model']));
        } finally {
            $lock->release();
        }
    }

    private function cameraMotionLabels(): array
    {
        return [
            'from_prompt' => 'From prompt',
            '360_orbit' => 'smooth 360-degree orbit around the product/subject',
            'fpv_first_person' => 'FPV first-person movement with natural handheld depth',
            'micro_zoom' => 'subtle micro zooms that reveal product details',
            'cyber_rain' => 'stylized cyber-rain movement with glossy futuristic atmosphere',
            'volumetric_layers' => 'volumetric layered parallax with cinematic depth',
        ];
    }

    private function adaptiveAspectRatio(?GeneratedAsset $source, array $preferred): string
    {
        $supported = ['16:9', '4:3', '1:1', '3:4', '9:16', '21:9'];
        $candidates = array_values(array_intersect($supported, array_map('strval', $preferred)));
        if ($candidates === []) {
            $candidates = ['16:9', '1:1', '9:16'];
        }
        $width = (float) ($source?->width ?: 0);
        $height = (float) ($source?->height ?: 0);
        if ($width <= 0 || $height <= 0) {
            return in_array('16:9', $candidates, true) ? '16:9' : $candidates[0];
        }
        $target = $width / $height;
        $best = $candidates[0];
        $bestDistance = PHP_FLOAT_MAX;
        foreach ($candidates as $ratio) {
            [$rw, $rh] = array_map('floatval', explode(':', $ratio));
            if ($rw <= 0 || $rh <= 0) {
                continue;
            }
            $distance = abs(($rw / $rh) - $target);
            if ($distance < $bestDistance) {
                $best = $ratio;
                $bestDistance = $distance;
            }
        }

        return $best;
    }

    private function videoProductionDirection(string $cameraMotion, int $duration, string $requestedRatio, string $providerRatio, bool $generateAudio, bool $hasSourceImage): string
    {
        $motion = $this->cameraMotionLabels()[$cameraMotion] ?? $cameraMotion;
        $audio = $generateAudio
            ? 'Include fitting music or synchronized natural audio where the model supports audio; keep it clean and marketing-safe.'
            : 'Do not add music, voice, sound effects, or ambient audio; generate a silent video.';
        $source = $hasSourceImage
            ? 'Use the supplied product/start-frame image as the primary visual reference; keep the exact product shape, logo, packaging, and brand colors recognizable.'
            : 'Keep the product or service visually central and easy to understand.';

        return 'VIDEO PRODUCTION DIRECTION: Create a polished marketing video, not a random cinematic clip. Duration: '.$duration.' seconds. Requested aspect ratio: '.$requestedRatio.'. Render aspect ratio: '.$providerRatio.'. Camera motion: '.$motion.'. '.$source.' Start the first 1-2 seconds with a clear marketing hook and immediate product visibility. Keep the middle focused on product benefits, realistic usage, premium lighting, stable composition, and campaign-ready pacing. End the final 1-2 seconds on brand promotion with clean space for logo/CTA. '.$audio.' Avoid missing products, cropped logos, unreadable text, distorted branding, abrupt cuts, and unrelated scenes.';
    }

    private function poster(GeneratedAsset $asset, string $businessName): string
    {
        $sourceId = data_get($asset->contentPrompt?->parameters, 'source_asset_id');
        $source = $sourceId ? GeneratedAsset::where('business_id', $asset->business_id)->where('public_id', $sourceId)->where('asset_type', 'image')->first() : null;
        if ($source?->thumbnail_path && Storage::disk('public')->exists($source->thumbnail_path)) {
            return $source->thumbnail_path;
        }
        if ($source?->file_path && Storage::disk('public')->exists($source->file_path)) {
            return $source->file_path;
        }
        $title = htmlspecialchars(mb_strimwidth($businessName, 0, 42, ''), ENT_XML1);
        $prompt = htmlspecialchars(mb_strimwidth((string) data_get($asset->contentPrompt?->parameters, 'original_prompt'), 0, 88, '...'), ENT_XML1);
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="1280" height="720"><defs><linearGradient id="g"><stop stop-color="#04152e"/><stop offset="1" stop-color="#087cff"/></linearGradient></defs><rect width="1280" height="720" fill="url(#g)"/><circle cx="640" cy="315" r="78" fill="#fff" fill-opacity=".18"/><path d="M620 270l85 45-85 45z" fill="#fff"/><text x="70" y="590" fill="#fff" font-family="Arial" font-size="48" font-weight="700">'.$title.'</text><text x="70" y="650" fill="#d7e9ff" font-family="Arial" font-size="25">'.$prompt.'</text></svg>';
        $path = 'generated-assets/posters/'.Str::ulid().'.svg';
        Storage::disk('public')->put($path, $svg);

        return $path;
    }

    private function videoRate(AiModel $model): ?int
    {
        $rate = CreditRateCard::where('feature_code', 'ai_video_generation')->where('is_active', '1')->where('model_id', $model->id)->first();

        return $rate ? max(1, (int) ($rate->minimum_credits ?: $rate->credits_per_unit)) : (filled(data_get($model->settings, 'credits')) ? max(1, (int) data_get($model->settings, 'credits')) : null);
    }

    private function inlineImage(GeneratedAsset $asset): array
    {
        $bytes = str_starts_with((string) $asset->file_path, 'http')
            ? Http::timeout(45)->get($asset->file_path)->throw()->body()
            : Storage::disk('public')->get($asset->file_path);

        return ['bytesBase64Encoded' => base64_encode($bytes), 'mimeType' => $asset->mime_type ?: 'image/png'];
    }

    private function ambassadorImage(int $businessId, int $ambassadorId): array
    {
        $url = DB::table('brand_ambassador_subscriptions as subscriptions')
            ->join('brand_ambassadors as ambassadors', 'ambassadors.id', '=', 'subscriptions.brand_ambassador_id')
            ->where('subscriptions.business_id', $businessId)->where('subscriptions.brand_ambassador_id', $ambassadorId)
            ->where('subscriptions.status', 'active')->where('subscriptions.current_period_end', '>', now())->value('ambassadors.image_url');
        if (! is_string($url) || $url === '') {
            throw new RuntimeException('Owned Brand Ambassador reference is unavailable.');
        }
        if (str_starts_with($url, 'http')) {
            $response = Http::timeout(45)->get($url)->throw();

            return ['bytesBase64Encoded' => base64_encode($response->body()), 'mimeType' => Str::before((string) $response->header('Content-Type'), ';') ?: 'image/jpeg'];
        }
        $path = ltrim(preg_replace('#^/?storage/#', '', $url), '/');

        return ['bytesBase64Encoded' => base64_encode(Storage::disk('public')->get($path)), 'mimeType' => Storage::disk('public')->mimeType($path) ?: 'image/jpeg'];
    }

    public function list($business, ?int $branchId = null, bool $includePending = false): array
    {
        return GeneratedAsset::with(['contentPrompt', 'model', 'aiGeneration.audit'])->where('business_id', $business->id)->where('asset_type', 'video')->whereIn('status', $includePending ? ['ready', 'pending', 'queued', 'processing', 'failed'] : ['ready'])->when($branchId, fn ($q) => $q->whereHas('contentProject', fn ($p) => $p->where('branch_id', $branchId)))->latest('id')->limit(100)->get()->map(fn ($asset) => $this->resource($asset))->all();
    }

    private function resource(GeneratedAsset $asset, ?string $model = null): array
    {
        $storageUrl = $asset->file_path ? Storage::disk('public')->url($asset->file_path) : null;
        $audit = $asset->aiGeneration?->audit;
        $queuedAt = $audit?->requested_at ?: $asset->aiGeneration?->created_at;
        $startedAt = $audit?->started_at;
        $completedAt = $audit?->responded_at
            ?: ($asset->status === 'ready' ? $asset->aiGeneration?->updated_at : null);

        return [
            'asset_id' => $asset->public_id,
            'status' => $asset->status,
            'thumbnail_url' => $asset->thumbnail_path ? url(Storage::disk('public')->url($asset->thumbnail_path)) : null,
            'video_url' => $storageUrl ? (str_starts_with($storageUrl, 'http') ? $storageUrl : url($storageUrl)) : null,
            'prompt' => $asset->contentPrompt?->prompt,
            'model_name' => data_get($asset->aiGeneration?->request_metadata, 'display_model_name') ?: ($model ?: $asset->model?->name),
            'aspect_ratio' => data_get($asset->metadata, 'aspect_ratio'),
            'resolution' => data_get($asset->metadata, 'resolution'),
            'generate_audio' => (bool) data_get($asset->contentPrompt?->parameters, 'generate_audio', true),
            'duration_seconds' => data_get($asset->metadata, 'actual_duration_seconds', (int) $asset->duration_seconds),
            'requested_duration_seconds' => (int) $asset->duration_seconds,
            'width' => $asset->width,
            'height' => $asset->height,
            'credits_charged' => (int) ($asset->aiGeneration?->credits_charged ?: data_get($asset->metadata, 'credits', 0)),
            'error' => data_get($asset->metadata, 'error'),
            'generated_at' => $completedAt?->toISOString(),
            'queued_at' => $queuedAt?->toISOString(),
            'started_at' => $startedAt?->toISOString(),
            'completed_at' => $completedAt?->toISOString(),
        ];
    }
}
