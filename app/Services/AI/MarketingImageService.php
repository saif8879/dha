<?php

namespace App\Services\AI;

use App\AI\AiProviderManager;
use App\AI\Data\ChatRequest;
use App\Models\AiGeneration;
use App\Models\AiGenerationContent;
use App\Models\AiModel;
use App\Models\ContentProject;
use App\Models\ContentPrompt;
use App\Models\CreditRateCard;
use App\Models\CreditWallet;
use App\Models\GeneratedAsset;
use App\Services\AI\Image\ApimartImageProviderAdapter;
use App\Services\Billing\CreditLedgerService;
use App\Services\Billing\CreditReservationService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class MarketingImageService
{
    private const TECHNIQUES = [
        'exploded view showing meaningful product components and construction',
        'authentic UGC advertisement with a believable customer-use moment',
        'premium newspaper print advertisement with disciplined editorial layout',
        '3D anamorphic billboard designed around forced perspective',
        'high-converting Meta feed or story advertisement with a single visual hierarchy',
        'intricate paper-craft interpretation made from layered cut paper',
        'premium retail display or shop-window installation',
        'large-format mall billboard adapted to the viewing distance',
        'giant-product outdoor installation with realistic environmental scale',
        'luxury premium showcase with museum-grade lighting and materials',
        'Times Square digital takeover with monumental urban scale',
        'digital billboard with bold distance-readable composition',
        'editorial product photography', 'cinematic hero shot',
        'minimal luxury campaign', 'seasonal lifestyle campaign',
        'premium holographic product campaign with restrained futuristic light',
    ];

    private const STYLES = [
        'auto', 'premium marketing', 'photorealistic', 'cinematic',
        'minimal luxury', 'UGC', '3D billboard', 'editorial',
        'paper craft', 'retail display',
    ];

    public function __construct(
        private readonly AiProviderManager $providers,
        private readonly CreditLedgerService $creditLedger,
        private readonly CreditReservationService $creditReservations,
        private readonly ContentSafetyService $safety,
        private readonly PromptEnhancementService $enhancer,
        private readonly ApimartImageProviderAdapter $apimartImages,
    ) {}

    public function configuration($business): array
    {
        $models = AiModel::with('provider')->where('model_type', 'image')->where('is_active', true)->get()
            ->filter(fn ($model) => $this->imageRate($model) !== null)
            ->sortBy(fn ($model) => (int) data_get($model->settings, 'display_order', 999))
            ->map(function ($model) {
                $available = $this->imageModelConfigured($model);

                return [
                    'id' => $model->id, 'code' => $model->code, 'name' => $model->name,
                    'provider' => $model->provider->code,
                    'available' => $available,
                    'credits' => $this->imageRate($model),
                    'estimated_seconds' => max(15, (int) data_get($model->settings, 'estimated_seconds', match ($model->provider->code) {
                        'gemini' => 45, 'openai' => 75, 'xai' => 60, 'apimart' => 120, default => 60,
                    })),
                ];
            })->values();
        $promptModel = $this->promptModel($business);

        return [
            'prompt_generation_credits' => $this->credits('ai_marketing_prompt', $promptModel),
            'image_models' => $models,
            'default_image_model_id' => data_get($models->firstWhere('available', true), 'id'),
            'aspect_ratios' => ['1:1', '16:9', '9:16'],
            'styles' => $this->enhancer->styles(),
            'wallet_balance' => max(0, (int) CreditWallet::where('business_id', $business->id)->value('balance') - (int) CreditWallet::where('business_id', $business->id)->value('reserved_balance')),
            'brand_ambassadors' => DB::table('brand_ambassador_subscriptions as subscriptions')
                ->join('brand_ambassadors as ambassadors', 'ambassadors.id', '=', 'subscriptions.brand_ambassador_id')
                ->where('subscriptions.business_id', $business->id)
                ->where('subscriptions.status', 'active')
                ->where('subscriptions.current_period_end', '>', now())
                ->orderBy('ambassadors.name')
                ->get(['ambassadors.public_id', 'ambassadors.name', 'ambassadors.tagline', 'ambassadors.image_url']),
            'business_logo_available' => $this->businessLogo($business->id) !== null,
        ];
    }

    public function generatePrompt($business, $user, array $input, ?AiModel $selectedModel = null, bool $allowFallback = true): array
    {
        $input['prompt'] = trim((string) ($input['prompt'] ?? '')) ?: 'Create a premium marketing creative for the most relevant active product or service of this business.';
        $this->safety->assertMediaPrompt($input['prompt'], 'image');
        $model = $selectedModel ?: $this->promptModel($business);
        if (! $this->providers->configured($model->provider->code)) {
            throw new RuntimeException("AI provider {$model->provider->name} is not configured.");
        }

        $context = $this->businessContext($business->id, $input['branch_id'] ?? null, $input['product_id'] ?? null);
        $analysis = $this->enhancer->analyze($input['prompt'], 'image');
        $variation = $this->creativeVariationContext($business->id, $input['branch_id'] ?? null, $input['style'] ?? 'auto', $context);
        $input = array_merge($input, [
            'creative_seed' => $variation['seed'],
            'original_prompt' => $analysis['original_prompt'],
            'enhancement_strength' => $analysis['enhancement_strength'],
            'locked_elements' => $analysis['locked_elements'],
            'selected_style' => $variation['style'],
            'typography_profile' => $variation['typography_profile'],
            'enhancer_version' => 'image_enhancer_v1',
            'validator_version' => 'prompt_validator_v1',
        ]);
        $credits = $this->credits('ai_marketing_prompt', $model);
        if (empty($input['credit_reservation_id'])) {
            $this->creditLedger->assertAvailable($business->id, $credits);
        }
        $system = $this->enhancer->imageSystemInstruction()."\n\n".$this->creativeDirectorInstructions()."\n\n".$this->safety->mediaSafetyInstruction();
        $ambassador = $this->ambassadorContext($business->id, $input['brand_ambassador_id'] ?? null);
        $payload = [
            'user_scene_request' => $analysis['normalized_prompt'],
            'locked_elements' => $analysis['locked_elements'],
            'enhancement_strength' => $analysis['enhancement_strength'],
            'aspect_ratio' => $input['aspect_ratio'],
            'campaign_style' => $variation['style'],
            'style_direction' => $variation['style_directive'],
            'typography_direction' => $variation['typography_directive'],
            'business_context' => $context,
            'brand_ambassador_context' => $ambassador,
            'novelty_brief' => $variation['brief'],
        ];
        $messages = [['role' => 'user', 'content' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]];
        $generation = $this->generation($business, $user, $model, 'marketing_image_prompt', $system.$messages[0]['content'], $input);

        try {
            $result = $this->providers->driver($model->provider->code)->chat(new ChatRequest($model->code, $system, $messages, 0.20, 1800));
            $enhanced = $this->enhancer->parse($result->text, $analysis, 'image', $variation);
            $rawOutputs = [$result->text];
            $inputTokens = $result->inputTokens;
            $outputTokens = $result->outputTokens;
            $latencyMs = $result->latencyMs;
            if ($enhanced['repair_required']) {
                $repairMessages = array_merge($messages, [
                    ['role' => 'assistant', 'content' => $result->text],
                    ['role' => 'user', 'content' => $this->enhancer->repairInstruction($enhanced)],
                ]);
                $repair = $this->providers->driver($model->provider->code)->chat(new ChatRequest($model->code, $system, $repairMessages, 0.10, 1800));
                $rawOutputs[] = $repair->text;
                $inputTokens += $repair->inputTokens;
                $outputTokens += $repair->outputTokens;
                $latencyMs += $repair->latencyMs;
                $enhanced = $this->enhancer->parse($repair->text, $analysis, 'image', $variation);
            }
            $enhanced['enhanced_prompt'] = $this->tenantSafePrompt($business->id, $enhanced['enhanced_prompt']);
            $this->safety->assertMediaPrompt($enhanced['enhanced_prompt'], 'image');

            return DB::transaction(function () use ($business, $user, $model, $generation, $result, $credits, $input, $enhanced, $rawOutputs, $inputTokens, $outputTokens, $latencyMs) {
                $providerCost = (int) ceil(
                    ($inputTokens * (int) $model->input_cost_units + $outputTokens * (int) $model->output_cost_units) / 1_000_000
                );
                $generation->update([
                    'input_tokens' => $inputTokens, 'output_tokens' => $outputTokens,
                    'provider_cost_minor' => $providerCost, 'currency' => 'INR',
                    'credits_charged' => $credits, 'status' => 'completed', 'latency_ms' => $latencyMs,
                    'response_metadata' => array_merge($result->metadata, ['enhancer_outputs' => $rawOutputs, 'quality' => [
                        'intent_fidelity_score' => $enhanced['intent_fidelity_score'],
                        'constraint_fidelity_score' => $enhanced['constraint_fidelity_score'],
                        'repair_required' => count($rawOutputs) > 1,
                    ]]),
                ]);
                AiGenerationContent::create(['ai_generation_id' => $generation->id, 'content_type' => 'text', 'content' => $enhanced['enhanced_prompt']]);
                $project = $this->project($business, $user, $input, 'prompt_ready');
                $prompt = ContentPrompt::create([
                    'content_project_id' => $project->id,
                    'prompt_type' => 'ai_marketing_image',
                    'prompt' => $enhanced['enhanced_prompt'],
                    'negative_prompt' => $enhanced['negative_prompt'] ?: null,
                    'parameters' => [
                        'aspect_ratio' => $input['aspect_ratio'],
                        'original_prompt' => $enhanced['original_prompt'],
                        'enhanced_prompt' => $enhanced['enhanced_prompt'],
                        'submitted_prompt' => null,
                        'selected_style' => $enhanced['style'],
                        'typography_profile' => $enhanced['typography_profile'],
                        'enhancement_strength' => $enhanced['enhancement_strength'],
                        'intent_fidelity_score' => $enhanced['intent_fidelity_score'],
                        'constraint_fidelity_score' => $enhanced['constraint_fidelity_score'],
                        'enhancer_version' => $enhanced['enhancer_version'],
                        'validator_version' => $enhanced['validator_version'],
                    ],
                    'ai_generation_id' => $generation->id,
                    'created_by' => $user->id,
                ]);
                $this->charge($business->id, $input['branch_id'] ?? null, $user->id, $generation, $credits, 'ai_marketing_prompt', 'AI marketing prompt generation');

                return [
                    'prompt' => $enhanced['enhanced_prompt'],
                    'original_prompt' => $enhanced['original_prompt'],
                    'enhanced_prompt' => $enhanced['enhanced_prompt'],
                    'negative_prompt' => $enhanced['negative_prompt'],
                    'style' => $enhanced['style'],
                    'typography_profile' => $enhanced['typography_profile'],
                    'enhancement_strength' => $enhanced['enhancement_strength'],
                    'intent_fidelity_score' => $enhanced['intent_fidelity_score'],
                    'prompt_id' => $prompt->id,
                    'credits_charged' => $credits,
                    'input_tokens' => $inputTokens,
                    'output_tokens' => $outputTokens,
                ];
            });
        } catch (\Throwable $error) {
            $generation->update(['status' => 'failed', 'error_code' => class_basename($error), 'response_metadata' => ['message' => $error->getMessage()]]);
            if ($allowFallback && $error instanceof RequestException) {
                foreach ($this->fallbackModels('chat', $model->id) as $fallback) {
                    try {
                        return $this->generatePrompt($business, $user, $input, $fallback, false);
                    } catch (RequestException) {
                        continue;
                    }
                }
            }
            throw $error;
        }
    }

    public function generateImage($business, $user, array $input, array $attemptedModelIds = []): array
    {
        $this->assertPromptAllowed((string) ($input['prompt'] ?? ''));
        $model = AiModel::with('provider')->whereKey($input['model_id'])->where('model_type', 'image')->where('is_active', true)->firstOrFail();
        $attemptedModelIds[] = $model->id;
        if (! $this->imageModelConfigured($model)) {
            // A clear 422 instead of a server error: the model's key is missing on the server.
            throw ValidationException::withMessages(['model_id' => $model->name.' is not set up on Dhanode yet. Please choose another model or contact support.']);
        }
        $credits = $this->imageRate($model);
        if ($credits === null) {
            throw ValidationException::withMessages(['model_id' => 'Selected image model has no active credit rate.']);
        }
        if (empty($input['credit_reservation_id'])) {
            $this->creditLedger->assertAvailable($business->id, $credits);
        }
        $submittedPrompt = trim((string) $input['prompt']);
        $context = $this->businessContext($business->id, $input['branch_id'] ?? null, $input['product_id'] ?? null);
        $variation = $this->creativeVariationContext($business->id, $input['branch_id'] ?? null, $input['style'] ?? 'auto', $context);
        $input['style'] = $variation['style'];
        $input['typography_profile'] = $variation['typography_profile'];
        $input['creative_seed'] = $variation['seed'];
        $input['original_prompt'] = $submittedPrompt;
        $input['prompt'] = $this->tenantSafePrompt($business->id, $input['prompt']);
        $input['prompt'] .= "\n\nLOCKED CAMPAIGN STYLE: {$variation['style']}. {$variation['style_directive']} This exact selected style must visibly control the final image. Do not replace it with another campaign treatment.";
        $input['prompt'] .= "\nTYPOGRAPHY SYSTEM FOR THIS GENERATION: {$variation['typography_directive']} Do not reuse the previous generation's font pairing, headline placement or text rhythm.";
        $input['prompt'] .= "\n\n".$this->ambassadorContext($business->id, $input['brand_ambassador_id'] ?? null);
        // Do not re-enhance a prompt already produced by the explicit enhancer.
        if (! (bool) ($input['specialized_prompt'] ?? false)) {
            $input['prompt'] = $this->specializeImagePrompt($business, $user, $input);
        }
        $copy = $this->marketingCopyDirective($business->id, $input['branch_id'] ?? null, $input['product_id'] ?? null, $variation);
        $input['prompt'] .= "\n\nCreate a distinctly new execution for variation seed {$variation['seed']}. {$variation['image_directive']} {$copy}";
        $input['prompt'] .= "\n\n".$this->safety->mediaSafetyInstruction();
        $input['submitted_prompt'] = $input['prompt'];
        $this->safety->assertMediaPrompt($input['prompt'], 'image');
        $logo = $this->businessLogo($business->id);
        $ambassador = $this->ambassadorReference($business->id, $input['brand_ambassador_id'] ?? null);
        if ((bool) ($input['use_brand_ambassador'] ?? false) && ! $ambassador) {
            throw new RuntimeException('Owned Brand Ambassador identity reference is unavailable. Generation stopped to prevent a random face.');
        }
        if ($logo) {
            $input['prompt'] .= "\n\nMANDATORY BRAND LOGO: use the supplied logo reference exactly as provided, preserve its shape, spelling, colors and proportions, and place it clearly in a clean corner or brand-safe header/footer. Do not redraw, reinterpret or replace it with text.";
        }
        $input['logo_included'] = $logo !== null;
        $input['ambassador_reference_included'] = $ambassador !== null;
        if ($ambassador) {
            $wardrobes = ['navy tailored separates with ivory accents', 'sage linen smart-casual outfit', 'burgundy contemporary formalwear', 'cream and terracotta textured ensemble', 'charcoal modern professional layers', 'teal elegant occasionwear', 'soft blue relaxed cotton ensemble', 'olive and sand contemporary separates'];
            $recentWardrobes = GeneratedAsset::where('business_id', $business->id)->where('asset_type', 'image')
                ->where('metadata->brand_ambassador_id', $input['brand_ambassador_id'])->latest('id')->limit(5)->get()
                ->map(fn ($asset) => data_get($asset->metadata, 'wardrobe_direction'))->filter()->all();
            $availableWardrobes = array_values(array_diff($wardrobes, $recentWardrobes));
            $input['wardrobe_direction'] = $availableWardrobes[random_int(0, count($availableWardrobes) - 1)];
            $input['prompt'] .= "\n\nMANDATORY IDENTITY REFERENCE: the supplied Brand Ambassador photograph is the identity source. Preserve the same face, facial structure, skin tone, hair and recognizable identity exactly. Never substitute, average, beautify into, or invent another person.";
            $input['prompt'] .= "\n\n".MarketingImageQuality::wardrobeInstruction($input['wardrobe_direction']);
        }
        $input['prompt'] = $this->tenantSafePrompt($business->id, $input['prompt']);
        $input['submitted_prompt'] = $input['prompt'];
        $this->safety->assertMediaPrompt($input['prompt'], 'image');
        $input['prompt'] .= "\n\n".MarketingImageQuality::instruction();
        $input['branding'] = app(MarketingBrandingContext::class)->details($business->id, $input['branch_id'] ?? null);
        $input['prompt'] .= "\n\n".app(MarketingBrandingContext::class)->instruction($business->id, $input['branch_id'] ?? null);
        $input['submitted_prompt'] = $input['prompt'];
        $input['source_prompt'] = $submittedPrompt;
        $generation = $this->generation($business, $user, $model, 'marketing_image', $input['prompt'], $input);
        $startedAt = hrtime(true);
        try {
            [$bytes, $mime, $metadata] = $this->image($model, $input['prompt'], $input['aspect_ratio'], array_values(array_filter([$ambassador, $logo])));
            $latencyMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);
            [$inputTokens, $outputTokens] = $this->usageTokens($metadata);
            $providerCost = (int) ceil(
                ($inputTokens * (int) $model->input_cost_units + $outputTokens * (int) $model->output_cost_units) / 1_000_000
            );
            $extension = $mime === 'image/jpeg' ? 'jpg' : 'png';
            $path = 'generated-assets/'.$business->public_id.'/'.Str::ulid().'.'.$extension;
            if (! Storage::disk('public')->put($path, $bytes)) {
                throw new RuntimeException('Generated image could not be saved.');
            }

            return DB::transaction(function () use ($business, $user, $model, $generation, $credits, $input, $path, $mime, $bytes, $metadata, $latencyMs, $inputTokens, $outputTokens, $providerCost) {
                $generation->update([
                    'input_tokens' => $inputTokens,
                    'output_tokens' => $outputTokens,
                    'provider_cost_minor' => $providerCost,
                    'currency' => 'INR',
                    'credits_charged' => $credits,
                    'status' => 'completed',
                    'latency_ms' => $latencyMs,
                    'response_metadata' => $metadata,
                ]);
                $project = $this->project($business, $user, $input, 'completed');
                $prompt = ContentPrompt::create(['content_project_id' => $project->id, 'prompt_type' => 'image_generation', 'prompt' => $input['prompt'], 'negative_prompt' => 'warped product geometry, duplicate objects, illegible or misspelled text, unrelated brands, impossible reflections, floating objects, incoherent shadows', 'parameters' => ['aspect_ratio' => $input['aspect_ratio'], 'original_prompt' => $input['original_prompt'], 'enhanced_prompt' => $input['prompt'], 'submitted_prompt' => $input['submitted_prompt'], 'selected_style' => $input['style'], 'typography_profile' => $input['typography_profile'], 'enhancer_version' => 'image_enhancer_v1'], 'ai_generation_id' => $generation->id, 'created_by' => $user->id]);
                $transaction = $this->charge($business->id, $input['branch_id'] ?? null, $user->id, $generation, $credits, 'ai_image_generation', 'AI image generation', isset($input['credit_reservation_id']) ? (int) $input['credit_reservation_id'] : null);
                $asset = GeneratedAsset::create([
                    'public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'content_project_id' => $project->id,
                    'content_prompt_id' => $prompt->id, 'asset_type' => 'image', 'provider_id' => $model->provider_id,
                    'model_id' => $model->id, 'file_path' => $path, 'mime_type' => $mime, 'file_size' => strlen($bytes),
                    'status' => 'ready', 'ai_generation_id' => $generation->id, 'credit_transaction_id' => $transaction,
                    'metadata' => array_merge($metadata, ['aspect_ratio' => $input['aspect_ratio'], 'style' => $input['style'], 'typography_profile' => $input['typography_profile'], 'brand_ambassador_id' => $input['brand_ambassador_id'] ?? null, 'wardrobe_direction' => $input['wardrobe_direction'] ?? null]),
                ]);

                return [
                    'asset_id' => $asset->public_id,
                    'image_url' => Storage::disk('public')->url($path),
                    'credits_charged' => $credits,
                    'credit_value_inr' => $credits, // Monthly Bundle: 1 credit = ₹1.
                    'input_tokens' => $inputTokens,
                    'output_tokens' => $outputTokens,
                    'total_tokens' => $inputTokens + $outputTokens,
                    'provider_cost_minor' => $providerCost,
                    'generation_time_ms' => $latencyMs,
                    'model' => $model->name,
                    'style' => $input['style'],
                    'typography_profile' => $input['typography_profile'],
                ];
            });
        } catch (\Throwable $error) {
            $generation->update(['status' => 'failed', 'error_code' => class_basename($error), 'response_metadata' => ['message' => $error->getMessage()]]);
            if ((bool) ($input['allow_model_fallback'] ?? false) && $this->shouldFailoverImage($error)) {
                $fallback = $this->fallbackModels('image', $model->id)
                    ->filter(fn (AiModel $candidate) => $candidate->provider_id === $model->provider_id)
                    ->reject(fn (AiModel $candidate) => in_array($candidate->id, $attemptedModelIds, true))
                    ->first(fn (AiModel $candidate) => $this->imageRate($candidate) !== null);
                if ($fallback) {
                    $input['model_id'] = $fallback->id;

                    return $this->generateImage($business, $user, $input, $attemptedModelIds);
                }
            }
            throw $error;
        }
    }

    private function shouldFailoverImage(\Throwable $error): bool
    {
        return $error instanceof RequestException
            || $error instanceof ConnectionException
            || ($error instanceof RuntimeException && Str::contains($error->getMessage(), ['returned no image', 'could not be saved']));
    }

    private function image(AiModel $model, string $prompt, string $ratio, array $references = []): array
    {
        if ($model->provider->code === 'apimart') {
            return $this->apimartImages->generate($model, $prompt, $ratio, $references);
        }
        if ($model->provider->code === 'openai') {
            $size = match ($ratio) {
                '16:9' => '1536x1024', '9:16' => '1024x1536', default => '1024x1024'
            };
            $client = Http::baseUrl(config('services.openai.base_url'))->withToken(config('services.openai.api_key'))->connectTimeout(15)->timeout(420);
            $payload = ['model' => $model->code, 'prompt' => $prompt, 'size' => $size, 'quality' => config('services.openai.image_quality', 'high')];
            if ($references !== []) {
                foreach ($references as $reference) {
                    $client = $client->attach('image[]', $reference['bytes'], $reference['filename'], ['Content-Type' => $reference['mime']]);
                }
                $response = $client->post('/images/edits', str_starts_with($model->code, 'gpt-image-2') ? $payload : $payload + ['input_fidelity' => 'high']);
            } else {
                $response = $client->post('/images/generations', $payload);
            }
            $response->throw();
            $data = $response->json();
            $base64 = data_get($data, 'data.0.b64_json');
            if (! is_string($base64)) {
                throw new RuntimeException('OpenAI returned no image.');
            }

            return [base64_decode($base64), 'image/png', [
                'provider_response' => $this->withoutImagePayload($data),
                'provider_response_id' => $data['id'] ?? null,
                'usage' => $data['usage'] ?? null,
            ]];
        }
        if ($model->provider->code === 'gemini') {
            $generationConfig = [
                'responseModalities' => ['IMAGE'],
                'imageConfig' => ['aspectRatio' => $ratio],
            ];
            $parts = [['text' => $prompt]];
            foreach ($references as $reference) {
                $parts[] = ['inlineData' => ['mimeType' => $reference['mime'], 'data' => base64_encode($reference['bytes'])]];
            }
            $client = Http::baseUrl(config('services.gemini.base_url'))
                ->withQueryParameters(['key' => config('services.gemini.api_key')])->connectTimeout(15)->timeout(420);
            $payload = ['contents' => [['parts' => $parts]], 'generationConfig' => $generationConfig];
            $response = $client->post("/models/{$model->code}:generateContent", $payload);
            if ($response->status() === 400) {
                // Some model revisions reject imageConfig despite supporting image
                // generation. Preserve the requested ratio in the prompt and retry
                // without the optional config rather than returning a server error.
                unset($payload['generationConfig']['imageConfig']);
                $response = $client->post("/models/{$model->code}:generateContent", $payload);
            }
            $response->throw();
            $data = $response->json();
            $part = collect(data_get($data, 'candidates.0.content.parts', []))->first(fn ($part) => isset($part['inlineData']['data']) || isset($part['inline_data']['data']));
            if (! $part) {
                // Retry a successful text-only candidate with Gemini multimodal output.
                $payload['generationConfig'] = ['responseModalities' => ['TEXT', 'IMAGE']];
                $payload['contents'][0]['parts'][0]['text'] .= "\n\nGenerate and return the final image now. Do not return only text.";
                $response = $client->post("/models/{$model->code}:generateContent", $payload);
                $response->throw();
                $data = $response->json();
                $part = collect(data_get($data, 'candidates.0.content.parts', []))->first(fn ($part) => isset($part['inlineData']['data']) || isset($part['inline_data']['data']));
            }
            $base64 = data_get($part, 'inlineData.data') ?: data_get($part, 'inline_data.data');
            $mime = data_get($part, 'inlineData.mimeType') ?: data_get($part, 'inline_data.mime_type') ?: 'image/png';
            if (! is_string($base64)) {
                throw new RuntimeException('Gemini returned no image.');
            }

            return [base64_decode($base64), $mime, [
                'provider_response' => $this->withoutImagePayload($data),
                'usage' => $data['usageMetadata'] ?? null,
            ]];
        }
        if ($model->provider->code === 'xai') {
            $client = Http::baseUrl(config('services.xai.base_url'))
                ->withToken(config('services.xai.api_key'))->acceptJson()->connectTimeout(15)->timeout(420);
            $payload = ['model' => $model->code, 'prompt' => $prompt, 'aspect_ratio' => $ratio, 'n' => 1];
            $reference = $references[0] ?? null;
            $response = $reference
                ? $client->post('/images/edits', $payload + ['image' => [
                    'url' => 'data:'.$reference['mime'].';base64,'.base64_encode($reference['bytes']),
                    'type' => 'image_url',
                ]])
                : $client->post('/images/generations', $payload);
            $response->throw();
            $data = $response->json();
            $url = data_get($data, 'data.0.url');
            if (! is_string($url)) {
                throw new RuntimeException('Grok returned no image URL.');
            }
            $download = Http::timeout(120)->get($url);
            $download->throw();

            return [$download->body(), data_get($data, 'data.0.mime_type', 'image/jpeg'), [
                'provider_response' => $this->withoutImagePayload($data),
                'usage' => $data['usage'] ?? null,
            ]];
        }
        throw new RuntimeException('Unsupported image provider.');
    }

    public function promptGenerationCredits($business): int
    {
        return $this->credits('ai_marketing_prompt', $this->promptModel($business));
    }

    public function enhanceVideoPrompt($business, $user, array $input, ?AiModel $selectedModel = null, bool $allowFallback = true): array
    {
        $input['prompt'] = trim((string) ($input['prompt'] ?? ''));
        $this->safety->assertMediaPrompt($input['prompt'], 'video');
        $model = $selectedModel ?: $this->promptModel($business);
        if (! $this->providers->configured($model->provider->code)) {
            throw new RuntimeException("AI provider {$model->provider->name} is not configured.");
        }

        $credits = $this->credits('ai_marketing_prompt', $model);
        if (empty($input['credit_reservation_id'])) {
            $this->creditLedger->assertAvailable($business->id, $credits);
        }
        $context = $this->businessContext($business->id, $input['branch_id'] ?? null, null);
        $analysis = $this->enhancer->analyze($input['prompt'], 'video');
        $sequence = (int) DB::table('ai_generations')->where('business_id', $business->id)
            ->where('generation_type', 'marketing_video')->where('status', 'completed')->count() + 1;
        $style = $this->enhancer->styleContext('auto', $sequence, $context);
        $input = array_merge($input, [
            'original_prompt' => $analysis['original_prompt'],
            'enhancement_strength' => $analysis['enhancement_strength'],
            'locked_elements' => $analysis['locked_elements'],
            'selected_style' => $style['style'],
            'enhancer_version' => 'video_enhancer_v1',
            'validator_version' => 'prompt_validator_v1',
        ]);
        $system = $this->enhancer->videoSystemInstruction()."\n\n".$this->safety->mediaSafetyInstruction();
        $source = filled($input['source_asset_id'] ?? null)
            ? 'A source image is selected. Preserve subject, identity, product geometry, logo, colours and recognizable details.'
            : 'No source image is selected. Use only verified business context and the user brief.';
        $payload = [
            'user_scene_request' => $analysis['normalized_prompt'],
            'locked_elements' => $analysis['locked_elements'],
            'enhancement_strength' => $analysis['enhancement_strength'],
            'aspect_ratio' => $input['aspect_ratio'],
            'duration_seconds' => 8,
            'video_model' => $input['video_model_name'] ?? 'selected video model',
            'reference_rule' => $source,
            'campaign_style' => $style['style'],
            'style_direction' => $style['style_directive'],
            'cinematography_profile' => $style['cinematography_profile'],
            'cinematography_direction' => $style['cinematography_directive'],
            'business_context' => $context,
        ];
        $messages = [['role' => 'user', 'content' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]];
        $generation = $this->generation($business, $user, $model, 'marketing_video_prompt', $system.$messages[0]['content'], $input);

        try {
            $result = $this->providers->driver($model->provider->code)->chat(new ChatRequest($model->code, $system, $messages, 0.20, 3000));
            $enhanced = $this->enhancer->parse($result->text, $analysis, 'video', $style);
            $rawOutputs = [$result->text];
            $inputTokens = $result->inputTokens;
            $outputTokens = $result->outputTokens;
            $latencyMs = $result->latencyMs;
            if ($enhanced['repair_required']) {
                $repairMessages = array_merge($messages, [
                    ['role' => 'assistant', 'content' => $result->text],
                    ['role' => 'user', 'content' => $this->enhancer->repairInstruction($enhanced)],
                ]);
                $repair = $this->providers->driver($model->provider->code)->chat(new ChatRequest($model->code, $system, $repairMessages, 0.10, 3000));
                $rawOutputs[] = $repair->text;
                $inputTokens += $repair->inputTokens;
                $outputTokens += $repair->outputTokens;
                $latencyMs += $repair->latencyMs;
                $enhanced = $this->enhancer->parse($repair->text, $analysis, 'video', $style);
            }
            $this->safety->assertMediaPrompt($enhanced['enhanced_prompt'], 'video');

            return DB::transaction(function () use ($business, $user, $model, $generation, $result, $credits, $input, $enhanced, $rawOutputs, $inputTokens, $outputTokens, $latencyMs) {
                $providerCost = (int) ceil(
                    ($inputTokens * (int) $model->input_cost_units + $outputTokens * (int) $model->output_cost_units) / 1_000_000
                );
                $generation->update([
                    'input_tokens' => $inputTokens, 'output_tokens' => $outputTokens,
                    'provider_cost_minor' => $providerCost, 'currency' => 'INR',
                    'credits_charged' => $credits, 'status' => 'completed', 'latency_ms' => $latencyMs,
                    'response_metadata' => array_merge($result->metadata, ['enhancer_outputs' => $rawOutputs, 'quality' => [
                        'intent_fidelity_score' => $enhanced['intent_fidelity_score'],
                        'constraint_fidelity_score' => $enhanced['constraint_fidelity_score'],
                        'repair_required' => count($rawOutputs) > 1,
                    ]]),
                ]);
                AiGenerationContent::create(['ai_generation_id' => $generation->id, 'content_type' => 'text', 'content' => $enhanced['enhanced_prompt']]);
                $project = ContentProject::create([
                    'public_id' => (string) Str::ulid(), 'business_id' => $business->id,
                    'branch_id' => $input['branch_id'] ?? null, 'created_by' => $user->id,
                    'title' => Str::limit($enhanced['original_prompt'], 100), 'content_type' => 'video',
                    'purpose' => 'marketing', 'status' => 'prompt_ready',
                ]);
                $prompt = ContentPrompt::create([
                    'content_project_id' => $project->id, 'prompt_type' => 'ai_marketing_video',
                    'prompt' => $enhanced['enhanced_prompt'], 'negative_prompt' => $enhanced['negative_prompt'] ?: null,
                    'parameters' => [
                        'aspect_ratio' => $input['aspect_ratio'],
                        'original_prompt' => $enhanced['original_prompt'],
                        'enhanced_prompt' => $enhanced['enhanced_prompt'],
                        'submitted_prompt' => null,
                        'enhancement_strength' => $enhanced['enhancement_strength'],
                        'intent_fidelity_score' => $enhanced['intent_fidelity_score'],
                        'constraint_fidelity_score' => $enhanced['constraint_fidelity_score'],
                        'enhancer_version' => $enhanced['enhancer_version'],
                        'validator_version' => $enhanced['validator_version'],
                    ],
                    'ai_generation_id' => $generation->id, 'created_by' => $user->id,
                ]);
                $this->charge($business->id, $input['branch_id'] ?? null, $user->id, $generation, $credits, 'ai_marketing_prompt', 'AI video prompt enhancement');

                return [
                    'prompt' => $enhanced['enhanced_prompt'],
                    'original_prompt' => $enhanced['original_prompt'],
                    'enhanced_prompt' => $enhanced['enhanced_prompt'],
                    'negative_prompt' => $enhanced['negative_prompt'],
                    'enhancement_strength' => $enhanced['enhancement_strength'],
                    'intent_fidelity_score' => $enhanced['intent_fidelity_score'],
                    'prompt_id' => $prompt->id,
                    'credits_charged' => $credits,
                    'input_tokens' => $inputTokens,
                    'output_tokens' => $outputTokens,
                ];
            });
        } catch (\Throwable $error) {
            $generation->update(['status' => 'failed', 'error_code' => class_basename($error), 'response_metadata' => ['message' => $error->getMessage()]]);
            if ($allowFallback && $error instanceof RequestException) {
                foreach ($this->fallbackModels('chat', $model->id) as $fallback) {
                    try {
                        return $this->enhanceVideoPrompt($business, $user, $input, $fallback, false);
                    } catch (RequestException) {
                        continue;
                    }
                }
            }
            throw $error;
        }
    }

    private function assertPromptAllowed(string $prompt): void
    {
        $this->safety->assertMediaPrompt($prompt, 'image');
    }

    private function specializeImagePrompt($business, $user, array $input): string
    {
        $model = $this->promptModel($business);
        if (! $this->providers->configured($model->provider->code)) {
            return $input['prompt'];
        }
        $context = $this->businessContext($business->id, $input['branch_id'] ?? null, $input['product_id'] ?? null);
        $analysis = $this->enhancer->analyze($input['prompt'], 'image');
        $variation = $this->creativeVariationContext($business->id, $input['branch_id'] ?? null, $input['style'] ?? 'auto', $context);
        $system = $this->enhancer->imageSystemInstruction()."\n\n".$this->creativeDirectorInstructions()."\n\n".$this->safety->mediaSafetyInstruction();
        $messages = [['role' => 'user', 'content' => json_encode(['user_scene_request' => $analysis['normalized_prompt'], 'locked_elements' => $analysis['locked_elements'], 'enhancement_strength' => $analysis['enhancement_strength'], 'aspect_ratio' => $input['aspect_ratio'], 'campaign_style' => $variation['style'], 'style_direction' => $variation['style_directive'], 'cinematography_direction' => $variation['cinematography_directive'], 'typography_direction' => $variation['typography_directive'], 'business_context' => $context, 'novelty_brief' => $variation['brief']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]];
        $request = function (AiModel $candidate) use ($business, $user, $input, $system, $messages, $analysis, $variation) {
            $generation = $this->generation($business, $user, $candidate, 'marketing_image_refinement', $system.$messages[0]['content'], array_merge($input, ['messages' => $messages]));
            try {
                $result = $this->providers->driver($candidate->provider->code)->chat(
                    new ChatRequest($candidate->code, $system, $messages, 0.20, 1500)
                );
                $cost = (int) ceil(
                    ($result->inputTokens * (int) $candidate->input_cost_units + $result->outputTokens * (int) $candidate->output_cost_units) / 1_000_000
                );
                $generation->update([
                    'input_tokens' => $result->inputTokens,
                    'output_tokens' => $result->outputTokens,
                    'provider_cost_minor' => $cost,
                    'currency' => 'INR',
                    'status' => 'completed',
                    'latency_ms' => $result->latencyMs,
                    'response_metadata' => $result->metadata,
                ]);
                AiGenerationContent::create([
                    'ai_generation_id' => $generation->id,
                    'content_type' => 'text',
                    'content' => $result->text,
                ]);
                $enhanced = $this->enhancer->parse($result->text, $analysis, 'image', $variation);
                $enhanced['enhanced_prompt'] = $this->tenantSafePrompt($business->id, $enhanced['enhanced_prompt']);
                $this->safety->assertMediaPrompt($enhanced['enhanced_prompt'], 'image');

                return $enhanced['enhanced_prompt'];
            } catch (\Throwable $error) {
                $generation->update(['status' => 'failed', 'error_code' => class_basename($error), 'response_metadata' => ['message' => $error->getMessage()]]);
                throw $error;
            }
        };
        try {
            return $request($model);
        } catch (RequestException $error) {
            foreach ($this->fallbackModels('chat', $model->id) as $fallback) {
                try {
                    return $request($fallback);
                } catch (RequestException) {
                    continue;
                }
            }
            throw $error;
        }
    }

    private function businessContext(int $businessId, ?int $branchId, ?int $productId): string
    {
        $business = DB::table('businesses')->where('id', $businessId)
            ->first(['name', 'legal_name', 'description', 'website_url', 'currency_code', 'logo_path']);
        $branch = $branchId ? DB::table('branches')->where('business_id', $businessId)->where('id', $branchId)
            ->first(['name', 'description', 'timezone']) : null;
        $products = DB::table('catalog_products')->where('business_id', $businessId)->where('status', 'active')
            ->when($branchId, fn ($q) => $q->where(fn ($q) => $q->whereNull('branch_id')->orWhere('branch_id', $branchId)))
            ->when($productId, fn ($q) => $q->where('id', $productId))->limit(20)
            ->get(['name', 'sku', 'category', 'description', 'price_minor', 'currency', 'discount_rule', 'features', 'metadata']);
        $answers = DB::table('business_training_answers as a')->join('business_training_sessions as s', 's.id', '=', 'a.training_session_id')->join('training_questions as q', 'q.id', '=', 'a.question_id')
            ->where('s.business_id', $businessId)->whereIn('s.status', ['completed', 'published'])
            ->when($branchId, fn ($q) => $q->where(fn ($q) => $q->whereNull('s.branch_id')->orWhere('s.branch_id', $branchId)))
            ->where(fn ($q) => $q->whereNotNull('a.answer_text')->orWhereNotNull('a.answer_json'))
            ->where(fn ($q) => $q->where('s.status', 'published')->orWhere('a.approval_status', 'approved'))
            ->orderByDesc('a.id')->limit(50)
            ->get(['q.question', 'a.answer_text', 'a.answer_json', 'a.ai_normalized_answer']);
        $brandKit = DB::table('brand_kits')->where('business_id', $businessId)->orderByDesc('is_default')->first([
            'name', 'logo_path', 'primary_color', 'secondary_color', 'accent_color', 'font_heading', 'font_body', 'tone_of_voice', 'brand_rules',
        ]);
        $hours = ($branchId ? DB::table('branch_working_hours')->where('branch_id', $branchId) : DB::table('business_working_hours')->where('business_id', $businessId))
            ->orderBy('day_of_week')->get(['day_of_week', 'is_closed', 'opens_at', 'closes_at']);
        $qa = DB::table('business_qa_entries')->where('business_id', $businessId)->where('status', 'active')
            ->when($branchId, fn ($q) => $q->where(fn ($q) => $q->whereNull('branch_id')->orWhere('branch_id', $branchId)))
            ->whereNotNull('current_answer')->latest('id')->limit(20)->get(['question', 'current_answer']);

        return implode("\n", [
            'BUSINESS='.json_encode($business, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'VERIFIED_BRANDING='.json_encode(app(MarketingBrandingContext::class)->details($businessId, $branchId), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'SELECTED_BRANCH='.json_encode($branch, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'ACTIVE_PRODUCTS_SERVICES='.json_encode($products, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'APPROVED_TRAINING='.json_encode($answers, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'BUSINESS_QA='.json_encode($qa, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'WORKING_HOURS='.json_encode($hours, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'BRAND_KIT='.json_encode($brandKit, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    }

    private function businessLogo(int $businessId): ?array
    {
        $path = DB::table('brand_kits')->where('business_id', $businessId)
            ->whereNotNull('logo_path')->orderByDesc('is_default')->value('logo_path')
            ?: DB::table('businesses')->where('id', $businessId)->value('logo_path');
        if (! is_string($path) || trim($path) === '' || str_starts_with($path, 'http')) {
            return null;
        }
        $path = ltrim(preg_replace('#^/?storage/#', '', trim($path)), '/');
        $disk = Storage::disk('public');
        if (! $disk->exists($path) || $disk->size($path) > 10 * 1024 * 1024) {
            return null;
        }
        $mime = (string) ($disk->mimeType($path) ?: '');
        if (! in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true)) {
            return null;
        }

        return [
            'bytes' => $disk->get($path),
            'mime' => $mime,
            'filename' => basename($path),
        ];
    }

    private function ambassadorReference(int $businessId, ?int $ambassadorId): ?array
    {
        if (! $ambassadorId) {
            return null;
        }
        $image = DB::table('brand_ambassador_subscriptions as subscriptions')
            ->join('brand_ambassadors as ambassadors', 'ambassadors.id', '=', 'subscriptions.brand_ambassador_id')
            ->where('subscriptions.business_id', $businessId)
            ->where('subscriptions.brand_ambassador_id', $ambassadorId)
            ->where('subscriptions.status', 'active')
            ->where('subscriptions.current_period_end', '>', now())
            ->value('ambassadors.image_url');
        if (! is_string($image) || trim($image) === '') {
            return null;
        }
        if (str_starts_with($image, 'http')) {
            $response = Http::timeout(30)->get($image);
            if (! $response->successful() || strlen($response->body()) > 10 * 1024 * 1024) {
                return null;
            }
            $mime = Str::before((string) $response->header('Content-Type'), ';');
            if (! in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true)) {
                return null;
            }

            return ['bytes' => $response->body(), 'mime' => $mime, 'filename' => 'brand-ambassador.'.($mime === 'image/png' ? 'png' : 'jpg')];
        }
        $path = ltrim(preg_replace('#^/?storage/#', '', trim($image)), '/');
        $disk = Storage::disk('public');
        if (! $disk->exists($path) || $disk->size($path) > 10 * 1024 * 1024) {
            return null;
        }
        $mime = (string) ($disk->mimeType($path) ?: '');
        if (! in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true)) {
            return null;
        }

        return ['bytes' => $disk->get($path), 'mime' => $mime, 'filename' => basename($path)];
    }

    private function marketingCopyDirective(int $businessId, ?int $branchId, ?int $productId, array $variation): string
    {
        $businessName = (string) DB::table('businesses')->where('id', $businessId)->value('name');
        $product = DB::table('catalog_products')->where('business_id', $businessId)->where('status', 'active')
            ->when($branchId, fn ($query) => $query->where(fn ($query) => $query->whereNull('branch_id')->orWhere('branch_id', $branchId)))
            ->when($productId, fn ($query) => $query->where('id', $productId))
            ->orderByDesc('id')->first(['name', 'category', 'description', 'features', 'price_minor', 'currency']);
        $productName = trim((string) ($product?->name ?: $businessName));
        $decodedFeatures = json_decode((string) ($product?->features ?? '[]'), true);
        $facts = collect(is_array($decodedFeatures) ? $decodedFeatures : [])->flatten()
            ->filter(fn ($value) => is_scalar($value) && trim((string) $value) !== '')
            ->map(fn ($value) => Str::limit(trim((string) $value), 80, ''))->unique()->take(8)->values()->all();
        $price = $product && (int) $product->price_minor > 0
            ? trim((string) $product->currency).' '.number_format(((int) $product->price_minor) / 100, 2)
            : null;
        $recentCopy = DB::table('content_prompts as prompts')
            ->join('content_projects as projects', 'projects.id', '=', 'prompts.content_project_id')
            ->where('projects.business_id', $businessId)->where('prompts.prompt_type', 'image_generation')
            ->when($branchId, fn ($query) => $query->where('projects.branch_id', $branchId))
            ->latest('prompts.id')->limit(10)->pluck('prompts.prompt')
            ->map(function ($prompt) {
                $copy = Str::contains($prompt, 'MANDATORY VISIBLE PROMOTIONAL COPY=')
                    ? Str::after($prompt, 'MANDATORY VISIBLE PROMOTIONAL COPY=')
                    : Str::after($prompt, 'AI COPYWRITER BRIEF=');

                return Str::limit(Str::before($copy, '. Render'), 600, '');
            })->filter()->values()->all();
        $brief = [
            'unique_generation_seed' => $variation['seed'],
            'tenant_business' => $businessName,
            'product_or_service' => $productName,
            'category' => $product?->category,
            'verified_description' => $product?->description,
            'verified_features' => $facts,
            'verified_price' => $price,
            'campaign_style' => $variation['style'],
            'typography_direction' => $variation['typography_directive'],
            'recent_copy_to_avoid' => $recentCopy,
        ];

        return 'AI COPYWRITER BRIEF='.json_encode($brief, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).'. '
            .'Create completely fresh, agency-grade visible promotional copy for this one image. You are not choosing from a fixed list: originate a new hook and wording for every unique_generation_seed. '
            .'Unless exact copy is supplied, prefer a 2-7 word headline and a 1-4 word CTA, with at most one short optional tagline. Omit optional supporting copy when space is limited; never shrink text to cram in extra copy. '
            .'Choose a professional text hierarchy, line-break rhythm, type-scale contrast, alignment and placement that suit this exact campaign style and composition. Vary left, right, offset, vertical, split-grid, editorial, lower-third and asymmetric systems naturally; do not default to centred text. '
            .'Do not reuse a headline, tagline, CTA, three-word phrase, hierarchy or alignment found in recent_copy_to_avoid. Do not use tired filler such as “Discover”, “Experience”, “Elevate”, “Reimagined”, “Learn More” or “Get Started” unless the user explicitly requested it. '
            .'Never invent discounts, prices, statistics, certifications, product features, availability or guarantees. Use verified_price and verified_features only when present. Preserve any exact visible wording explicitly supplied by the user and generate only the missing campaign elements. '
            .'Render the resulting copy directly in the image with flawless spelling, premium typography, strong contrast and mobile-feed readability. Never print this brief, JSON keys, seed, instructions or quotation marks. '
            .'The advertisement is incomplete if its copy is generic, repeated, awkward, tiny, cropped, misspelled, visually unbalanced or disconnected from the product.';
    }

    private function ambassadorContext(int $businessId, ?int $ambassadorId): string
    {
        if (! $ambassadorId) {
            return 'BRAND_AMBASSADOR_MODE=WITHOUT_AMBASSADOR';
        }
        $ambassador = DB::table('brand_ambassador_subscriptions as subscriptions')
            ->join('brand_ambassadors as ambassadors', 'ambassadors.id', '=', 'subscriptions.brand_ambassador_id')
            ->where('subscriptions.business_id', $businessId)
            ->where('subscriptions.brand_ambassador_id', $ambassadorId)
            ->where('subscriptions.status', 'active')
            ->where('subscriptions.current_period_end', '>', now())
            ->first(['ambassadors.name', 'ambassadors.tagline', 'ambassadors.description', 'ambassadors.appearance_prompt', 'ambassadors.image_url']);
        if (! $ambassador) {
            throw new RuntimeException('Selected Brand Ambassador is unavailable.');
        }

        return 'BRAND_AMBASSADOR_MODE=WITH_AMBASSADOR'."\nBRAND_AMBASSADOR=".json_encode($ambassador, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function creativeDirectorInstructions(): string
    {
        return 'You are an elite global advertising creative director. Produce exactly one self-contained, production-ready, exceptionally premium image-generation prompt grounded in the supplied tenant context. The result must feel commissioned from a top international branding agency, not like a generic AI template. '
            .'First infer the real product/service, audience, offer and business location only from ACTIVE_PRODUCTS_SERVICES, APPROVED_TRAINING, BUSINESS_QA, BUSINESS and SELECTED_BRANCH. '
            .'The supplied campaign_style is locked: use that exact treatment and never silently substitute another. Only when campaign_style is explicitly auto may you select one strongest treatment from: '.implode('; ', self::TECHNIQUES).'. '
            .'Choose exploded view only for products with meaningful parts; UGC for credible use/testimonial moments; newspaper for editorial trust; Meta ads for conversion; '
            .'paper craft for playful tactile brands; retail/mall/billboard/Times Square/giant product for suitable out-of-home impact; premium showcase for luxury positioning. '
            .'Never print the treatment name, slash command, reasoning, JSON, headings or notes. Never invent a price, discount, feature, certification, location, person, logo or claim. '
            .'If facts are sparse, create a brand-safe concept without unsupported copy. Respect BRAND_KIT colors, typography, tone and logo placement guidance; do not redraw or hallucinate a logo. '
            .'Specify immaculate subject fidelity and one bold, instantly readable campaign idea. Use feature-film-calibre production design, believable hero scale, purposeful camera height and lens, optical foreground/midground/background separation, motivated key/fill/rim/practical lighting, atmospheric depth, tactile micro-materials, physically correct reflections and contact shadows, premium highlight roll-off, rich shadow detail and sophisticated colour science. Compose for the exact aspect ratio with disciplined grid and text-safe zones. Demand luxury-campaign polish, emotional storytelling, believable production detail, crisp focal hierarchy and an export-ready commercial finish that does not look like a generic AI render. '
            .'Treat the NOVELTY BRIEF as mandatory: each execution must differ in treatment, composition, setting, camera, lighting and visual rhythm while remaining appropriate to the product. '
            .'Unless the user explicitly requests no text, create a finished campaign banner with a short headline and CTA; include only essential supplied factual copy in a refined editorial hierarchy. Keep promotional copy confident and benefit-led without inventing claims. Put exact copy in quotation marks and reserve clean high-contrast typography zones. '
            .MarketingImageQuality::instruction()
            .'Avoid warped products, duplicate objects, misspelled or illegible text, watermarks and unrelated brands. Keep enhanced_prompt under 3000 characters and place it inside the required strict JSON response.';
    }

    private function creativeVariationContext(int $businessId, ?int $branchId, ?string $requestedStyle = 'auto', string $productContext = ''): array
    {
        $completed = DB::table('ai_generations')->where('business_id', $businessId)
            ->where('generation_type', 'marketing_image')->where('status', 'completed')
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))->count();
        $sequence = $completed + 1;
        $style = $this->enhancer->styleContext($requestedStyle, $sequence, $productContext);
        $density = ['balanced', 'rich', 'minimal', 'editorial', 'balanced', 'rich'][$completed % 6].': use readable headline, benefit-led tagline and CTA; always reserve space for the verified brand/contact footer. Rich means richer art direction, not tiny text or paragraphs. Preserve all exact supplied copy';
        $holographicRule = str_contains(Str::lower($style['style']), 'holographic')
            ? 'Use a refined holographic treatment for this sequence only.'
            : 'Do not default to holograms, neon sci-fi glow, floating HUD panels, translucent glass products or cyberpunk styling.';
        $seed = strtolower((string) Str::ulid());

        return array_merge($style, [
            'seed' => $seed,
            'brief' => "Creative sequence: {$sequence}. Variation seed: {$seed}. MANDATORY campaign style: {$style['style']}. {$style['style_directive']} CINEMATOGRAPHY: {$style['cinematography_directive']} TYPOGRAPHY: {$style['typography_directive']} COPY DENSITY: {$density}. {$holographicRule} Transform the verified product/service facts into a persuasive marketing concept. Do not default to a generic centered studio hero shot and do not reuse the previous campaign's wording, font pairing or layout.",
            'image_directive' => "MANDATORY campaign style: {$style['style']}. {$style['style_directive']} CINEMATOGRAPHY PROFILE: {$style['cinematography_profile']}. {$style['cinematography_directive']} TYPOGRAPHY PROFILE: {$style['typography_profile']}. {$style['typography_directive']} COPY DENSITY: {$density}. The final image must unmistakably read as a polished paid-media campaign in this style. {$holographicRule} Change at least four of composition, environment, camera angle, scale, lighting, palette, material treatment, typography and subject interaction. Preserve factual brand/product identity.",
        ]);
    }

    private function promptModel($business): AiModel
    {
        $modelId = DB::table('business_ai_settings')->where('business_id', $business->id)->whereNull('branch_id')->value('chat_model_id');

        return AiModel::with('provider')->whereKey($modelId)->where('model_type', 'chat')->first()
            ?: AiModel::with('provider')->where('model_type', 'chat')->where('is_active', true)->whereHas('provider', fn ($q) => $q->where('code', 'gemini'))->firstOrFail();
    }

    private function fallbackModels(string $type, int $excludeModelId)
    {
        return AiModel::with('provider')->where('model_type', $type)->where('is_active', true)
            ->whereKeyNot($excludeModelId)->get()
            ->filter(fn (AiModel $model) => $type === 'image'
                ? $this->imageModelConfigured($model)
                : $this->providers->configured($model->provider->code))
            ->sortBy(fn (AiModel $model) => $model->code === 'gemini-3.1-flash-lite' ? 0 : ($model->provider->code === 'gemini' ? 1 : 2));
    }

    public function imageModelConfigured(AiModel $model): bool
    {
        return $model->provider->code === 'apimart'
            ? $this->apimartImages->configured($model)
            : $this->providers->configured($model->provider->code);
    }

    private function credits(string $feature, AiModel $model): int
    {
        $rate = CreditRateCard::where('feature_code', $feature)->where('is_active', '1')->where(fn ($q) => $q->where('model_id', $model->id)->orWhereNull('model_id'))->orderByRaw('model_id IS NULL')->first();

        return max(1, (int) ($rate?->minimum_credits ?: $rate?->credits_per_unit ?: 2));
    }

    private function imageRate(AiModel $model): ?int
    {
        $rate = CreditRateCard::where('feature_code', 'ai_image_generation')->where('is_active', '1')
            ->where('model_id', $model->id)->first();
        if (! $rate) {
            return null;
        }

        return max(1, (int) ($rate->minimum_credits ?: $rate->credits_per_unit));
    }

    private function tenantSafePrompt(int $businessId, string $prompt): string
    {
        $businessName = trim((string) DB::table('businesses')->where('id', $businessId)->value('name'));
        if ($businessName === '' || Str::contains(Str::lower($businessName), 'dhanode')) {
            return $prompt;
        }

        return preg_replace('/\bDhanode\b/iu', $businessName, $prompt) ?? $prompt;
    }

    private function generation($business, $user, AiModel $model, string $type, string $prompt, array $metadata): AiGeneration
    {
        $metadata['prompt'] = $prompt;

        return AiGeneration::create(['public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'branch_id' => $metadata['branch_id'] ?? null, 'user_id' => $user->id, 'provider_id' => $model->provider_id, 'model_id' => $model->id, 'generation_type' => $type, 'prompt_hash' => hash('sha256', $prompt), 'status' => 'processing', 'request_metadata' => $metadata]);
    }

    private function usageTokens(array $metadata): array
    {
        $usage = $metadata['usage'] ?? [];
        $input = (int) (data_get($usage, 'input_tokens')
            ?? data_get($usage, 'input_tokens_details.text_tokens')
            ?? data_get($usage, 'promptTokenCount')
            ?? 0);
        $output = (int) (data_get($usage, 'output_tokens')
            ?? data_get($usage, 'output_tokens_details.image_tokens')
            ?? data_get($usage, 'candidatesTokenCount')
            ?? 0);

        return [$input, $output];
    }

    private function withoutImagePayload(array $data): array
    {
        array_walk_recursive($data, function (&$value, $key): void {
            if (in_array($key, ['b64_json', 'data'], true)
                && is_string($value) && strlen($value) > 4096) {
                $value = '[binary image payload omitted; stored as generated asset]';
            }
        });

        return $data;
    }

    private function project($business, $user, array $input, string $status): ContentProject
    {
        return ContentProject::create(['public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'branch_id' => $input['branch_id'] ?? null, 'created_by' => $user->id, 'title' => Str::limit($input['prompt'], 100), 'content_type' => 'image', 'purpose' => 'marketing', 'status' => $status]);
    }

    private function charge(int $businessId, ?int $branchId, int $userId, AiGeneration $generation, int $credits, string $type, string $description, ?int $reservationId = null): int
    {
        return $reservationId
            ? $this->creditReservations->consume($reservationId, $credits, $branchId, $userId, $type, 'ai_generation', $generation->public_id, $description, ['model_id' => $generation->model_id])
            : $this->creditLedger->debit($businessId, $branchId, $userId, $credits, $type, 'ai_generation', $generation->public_id, $description, ['model_id' => $generation->model_id]);
    }
}
