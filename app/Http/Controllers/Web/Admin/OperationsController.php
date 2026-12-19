<?php

namespace App\Http\Controllers\Web\Admin;

use App\AI\AiProviderManager;
use App\Http\Controllers\Controller;
use App\Models\AiGeneration;
use App\Models\AiModel;
use App\Services\AI\MarketingImageService;
use App\Services\AI\Video\VideoProviderManager;
use App\Services\Billing\CreditSourceReport;
use App\Services\Platform\PlatformAuditLogger;
use App\Services\Platform\SchedulerHeartbeat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class OperationsController extends Controller
{
    public function __construct(private readonly PlatformAuditLogger $audit) {}

    private function safe(callable $probe, mixed $fallback = 0): mixed
    {
        try {
            return $probe();
        } catch (Throwable) {
            return $fallback;
        }
    }

    public function ai(Request $r)
    {
        $q = trim((string) $r->query('q', ''));
        $status = trim((string) $r->query('status', ''));
        $type = trim((string) $r->query('type', ''));

        // Runs, not audit entries: the audit log started later, so it misses the older runs.
        $query = DB::table('ai_generations')
            ->leftJoin('ai_generation_audits', 'ai_generation_audits.ai_generation_id', '=', 'ai_generations.id')
            ->leftJoin('businesses', 'businesses.id', '=', 'ai_generations.business_id')
            ->leftJoin('ai_models', 'ai_models.id', '=', 'ai_generations.model_id');

        if ($q !== '') {
            $query->where(function ($sq) use ($q) {
                $sq->where('businesses.name', 'like', "%{$q}%")
                    ->orWhere('businesses.public_id', 'like', "%{$q}%")
                    ->orWhere('ai_generations.public_id', 'like', "%{$q}%")
                    ->orWhere('ai_models.name', 'like', "%{$q}%")
                    ->orWhere('ai_generations.generation_type', 'like', "%{$q}%");
            });
        }

        if ($status !== '' && $status !== 'all') {
            $query->where('ai_generations.status', $status);
        }

        if ($type !== '' && $type !== 'all') {
            $query->where('ai_generations.generation_type', 'like', "%{$type}%");
        }

        $audits = $query->select([
            'ai_generations.id',
            'ai_generations.public_id as ai_public_id',
            'ai_generations.business_id',
            'ai_generations.generation_type',
            'ai_generations.status',
            'ai_generations.input_tokens as prompt_tokens',
            'ai_generations.output_tokens as completion_tokens',
            'ai_generations.provider_cost_minor',
            'ai_generations.currency as provider_currency',
            'ai_generations.credits_charged',
            'ai_generations.created_at as requested_at',
            'ai_generation_audits.error_message',
            'businesses.name as business_name',
            'businesses.public_id as business_public_id',
            'ai_models.name as model_name',
            'ai_models.model_type as model_type',
        ])
        ->selectRaw('COALESCE(ai_generations.input_tokens, 0) + COALESCE(ai_generations.output_tokens, 0) as total_tokens')
        ->selectRaw('COALESCE(ai_generation_audits.duration_ms, ai_generations.latency_ms) as duration_ms')
        ->latest('ai_generations.created_at')
        ->latest('ai_generations.id')
        ->paginate(30)
        ->withQueryString();

        $summary = AiGeneration::platformTotals();
        $summary['credits_used_everywhere'] = (int) DB::table('credit_wallets')->sum('lifetime_consumed');

        return view('admin-panel.operations.ai', compact('audits', 'summary', 'q', 'status', 'type'));
    }

    public function credits(Request $r, CreditSourceReport $sources)
    {
        $q = trim((string) $r->query('q', ''));

        $query = DB::table('credit_wallets')
            ->join('businesses', 'businesses.id', '=', 'credit_wallets.business_id')
            ->whereNull('businesses.deleted_at');

        if ($q !== '') {
            $query->where(function ($sq) use ($q) {
                $sq->where('businesses.name', 'like', "%{$q}%")
                    ->orWhere('businesses.public_id', 'like', "%{$q}%");
            });
        }

        $wallets = $query->orderByDesc('credit_wallets.balance')
            ->select([
                'credit_wallets.*',
                'businesses.public_id',
                'businesses.name as business_name',
                'businesses.status as business_status',
            ])
            ->paginate(30)
            ->withQueryString();

        $summary = [
            'total_balance' => (int) DB::table('credit_wallets')->sum('balance'),
            'total_reserved' => (int) DB::table('credit_wallets')->sum('reserved_balance'),
            'total_consumed' => (int) DB::table('credit_wallets')->sum('lifetime_consumed'),
            'wallets_count' => DB::table('credit_wallets')->count(),
        ] + $sources->totals();
        $sources->addTo($wallets->getCollection());

        return view('admin-panel.operations.credits', compact('wallets', 'summary', 'q'));
    }

    public function generationControl(Request $r, VideoProviderManager $videoProviders, MarketingImageService $images)
    {
        // Without a provider key on this server customers see the model as "not available".
        $ready = AiModel::with('provider')->whereIn('model_type', ['image', 'video'])->get()
            ->mapWithKeys(fn (AiModel $model) => [$model->id => $model->model_type === 'video' ? $videoProviders->configured($model) : $images->imageModelConfigured($model)]);
        $models = DB::table('ai_models')
            ->join('ai_providers', 'ai_providers.id', '=', 'ai_models.provider_id')
            ->whereIn('ai_models.model_type', ['image', 'video'])
            ->select('ai_models.*', 'ai_providers.name as provider_name')
            ->orderBy('ai_models.model_type')
            ->orderBy('ai_models.name')
            ->get()
            ->each(function ($model) use ($ready): void {
                $model->has_key = (bool) ($ready[$model->id] ?? false);
            });
        $withoutKey = $models->filter(fn ($model) => $model->is_active && ! $model->has_key)->pluck('name');

        $jobs = DB::table('scheduled_jobs')
            ->leftJoin('businesses', 'businesses.id', '=', 'scheduled_jobs.business_id')
            ->whereIn('scheduled_jobs.job_type', ['ai_image_generation', 'ai_video_generation'])
            ->select('scheduled_jobs.*', 'businesses.name as business_name', 'businesses.public_id as business_public_id')
            ->orderByDesc('scheduled_jobs.id')
            ->paginate(30);

        $summary = [
            'total_models' => $models->count(),
            'active_models' => $models->where('is_active', true)->count(),
            'total_jobs' => DB::table('scheduled_jobs')->whereIn('job_type', ['ai_image_generation', 'ai_video_generation'])->count(),
            'pending_jobs' => DB::table('scheduled_jobs')->whereIn('job_type', ['ai_image_generation', 'ai_video_generation'])->whereIn('status', ['pending', 'queued'])->count(),
        ];

        return view('admin-panel.operations.generation-control', compact('models', 'jobs', 'summary', 'withoutKey'));
    }

    public function updateGenerationModel(Request $r, int $model)
    {
        $d = $r->validate(['name' => 'required|string|max:120', 'credits' => 'required|integer|min:0|max:100000', 'estimated_seconds' => 'nullable|integer|min:1|max:7200', 'is_active' => 'nullable|boolean', 'modes' => 'nullable|string|max:100', 'ratios' => 'nullable|string|max:100', 'resolutions' => 'nullable|string|max:100', 'durations' => 'nullable|string|max:100', 'duration_min' => 'nullable|integer|min:1|max:30', 'duration_max' => 'nullable|integer|min:1|max:30', 'max_references' => 'nullable|integer|min:1|max:30', 'generate_audio' => 'nullable|boolean', 'reason' => 'required|string|min:10|max:500']);
        $row = DB::table('ai_models')->where('id', $model)->whereIn('model_type', ['image', 'video'])->first();
        abort_unless($row, 404);
        $settings = json_decode((string) $row->settings, true) ?: [];
        $before = ['name' => $row->name, 'is_active' => (bool) $row->is_active, 'settings' => $settings];
        $settings['credits'] = (int) $d['credits'];
        if (filled($d['estimated_seconds'] ?? null)) {
            $settings['estimated_seconds'] = (int) $d['estimated_seconds'];
        }if ($row->model_type === 'video') {
            foreach (['modes', 'ratios', 'resolutions'] as $key) {
                if (filled($d[$key] ?? null)) {
                    // Requests send these in lower case ("adaptive", "720p"); "Adaptive" typed here must still match.
                    $settings[$key] = array_values(array_unique(array_filter(array_map(fn ($value) => strtolower(trim($value)), explode(',', $d[$key])))));
                }
            }
            $unknown = array_diff(filled($d['ratios'] ?? null) ? $settings['ratios'] : [], ['16:9', '9:16', '4:3', '1:1', '3:4', '21:9', '3:2', '2:3', 'adaptive']);
            abort_if($unknown !== [], 422, 'Unknown aspect ratio: '.implode(', ', $unknown).'. Use 16:9, 9:16, 4:3, 1:1, 3:4, 21:9 or adaptive.');
            if (filled($d['durations'] ?? null)) {
                $settings['durations'] = array_values(array_unique(array_map('intval', array_filter(array_map('trim', explode(',', $d['durations']))))));
            }$settings['duration_min'] = (int) ($d['duration_min'] ?? ($settings['duration_min'] ?? 4));
            $settings['duration_max'] = (int) ($d['duration_max'] ?? ($settings['duration_max'] ?? 8));
            abort_if($settings['duration_max'] < $settings['duration_min'], 422, 'Maximum duration must be greater than or equal to minimum.');
            $settings['max_references'] = (int) ($d['max_references'] ?? ($settings['max_references'] ?? 3));
            $settings['generate_audio'] = $r->boolean('generate_audio');
        }$after = ['name' => $d['name'], 'is_active' => $r->boolean('is_active'), 'settings' => $settings];
        DB::transaction(function () use ($r, $row, $d, $settings, $before, $after) {
            DB::table('ai_models')->where('id', $row->id)->update(['name' => $d['name'], 'is_active' => $r->boolean('is_active'), 'settings' => json_encode($settings), 'updated_at' => now()]);
            if ($row->model_type === 'image') {
                DB::table('credit_rate_cards')->updateOrInsert(['feature_code' => 'ai_image_generation', 'model_id' => $row->id], ['provider_id' => $row->provider_id, 'unit_type' => 'generation', 'unit_size' => 1, 'credits_per_unit' => (int) $d['credits'], 'minimum_credits' => (int) $d['credits'], 'effective_from' => now(), 'is_active' => $r->boolean('is_active') ? '1' : '0', 'updated_at' => now(), 'created_at' => now()]);
            }$this->audit->record($r, 'platform.ai_model.updated', 'AiModel', $row->id, $before, $after, $d['reason']);
        });

        return back()->with('success', 'Generation model updated and audited.');
    }

    public function audit()
    {
        $logs = DB::table('audit_logs')->leftJoin('users', 'users.id', '=', 'audit_logs.user_id')->select('audit_logs.*', 'users.name as user_name')->orderByDesc('audit_logs.id')->paginate(40);

        return view('admin-panel.operations.audit', compact('logs'));
    }

    public function health()
    {
        $probes = [];
        $probes['database'] = $this->safe(fn () => DB::select('select 1') ? 'healthy' : 'failed', 'failed');
        $probes['cache'] = $this->safe(function () {
            Cache::put('platform-health-probe', 'ok', 10);

            return Cache::get('platform-health-probe') === 'ok' ? 'healthy' : 'failed';
        }, 'failed');
        $probes['queue'] = ['status' => config('queue.default') === 'sync' ? 'warning' : 'healthy', 'driver' => config('queue.default')];
        $probes['scheduler'] = ['status' => $this->safe(fn () => SchedulerHeartbeat::running() ? 'healthy' : 'not running', 'failed'), 'last_run' => $this->safe(fn () => SchedulerHeartbeat::lastRun()?->diffForHumans(), null), 'overdue' => $this->safe(fn () => DB::table('scheduled_jobs')->whereIn('status', ['pending', 'queued'])->where('scheduled_at', '<', now()->subMinutes(10))->count(), 0)];
        $probes['providers'] = $this->safe(fn () => DB::table('ai_providers')->get(['code', 'name', 'is_active'])->map(fn ($p) => ['name' => $p->name, 'status' => ! $p->is_active ? 'disabled' : ($this->providerHasKey($p->code) ? 'configured' : 'no key on this server')])->all(), []);
        $probes['whatsapp'] = $this->safe(fn () => ['status' => 'healthy', 'connected' => DB::table('whatsapp_accounts')->where('connection_status', 'connected')->whereNull('deleted_at')->count(), 'failed_events' => DB::table('whatsapp_webhook_events')->where('processing_status', 'failed')->where('created_at', '>=', now()->subDay())->count()], ['status' => 'warning', 'connected' => 0, 'failed_events' => 0]);
        $probes['meta'] = $this->safe(fn () => ['status' => 'healthy', 'connected' => DB::table('social_accounts')->where('provider', 'meta')->where('status', 'connected')->count(), 'stale' => DB::table('social_accounts')->where('provider', 'meta')->whereNotNull('last_synced_at')->where('last_synced_at', '<', now()->subDay())->count()], ['status' => 'warning', 'connected' => 0, 'stale' => 0]);

        return view('admin-panel.operations.health', compact('probes'));
    }

    private function providerHasKey(string $code): bool
    {
        return $code === 'apimart'
            ? collect([config('services.apimart.key'), config('services.apimart.keys'), config('services.apimart.image_keys')])->flatten()->filter()->isNotEmpty()
            : app(AiProviderManager::class)->configured($code);
    }

    public function featureFlags()
    {
        $flags = DB::table('platform_feature_flags')->orderBy('key')->paginate(30);

        return view('admin-panel.operations.feature-flags', compact('flags'));
    }

    public function updateFeatureFlag(Request $r)
    {
        $d = $r->validate(['key' => 'required|regex:/^[a-z0-9_.-]+$/|max:120', 'name' => 'required|string|max:160', 'description' => 'nullable|string|max:1000', 'enabled' => 'nullable|boolean', 'rules' => 'nullable|json', 'reason' => 'required|string|min:10|max:500']);
        $before = (array) (DB::table('platform_feature_flags')->where('key', $d['key'])->first() ?? []);
        DB::transaction(function () use ($r, $d, $before) {
            DB::table('platform_feature_flags')->updateOrInsert(['key' => $d['key']], ['name' => $d['name'], 'description' => $d['description'] ?? null, 'enabled' => $r->boolean('enabled'), 'rules' => $d['rules'] ?? null, 'updated_by' => $r->user()->id, 'updated_at' => now(), 'created_at' => now()]);
            $after = (array) DB::table('platform_feature_flags')->where('key', $d['key'])->first();
            $this->audit->record($r, 'platform.feature_flag.updated', 'FeatureFlag', $d['key'], $before, $after, $d['reason']);
        });

        return back()->with('success', 'Feature flag saved and audited.');
    }

    private function formatGenerationRecord($item): object
    {
        $reqMeta = json_decode((string) ($item->request_metadata ?? ''), true) ?: [];
        $resMeta = json_decode((string) ($item->response_metadata ?? ''), true) ?: [];
        $params = json_decode((string) ($item->prompt_parameters ?? ''), true) ?: [];

        // Determine media type
        $isVideo = str_contains(strtolower($item->generation_type ?? ''), 'video')
            || ($item->model_type ?? '') === 'video'
            || ($item->asset_type ?? '') === 'video';

        $mediaKind = $isVideo ? 'video' : 'image';

        // Resolve Media and Thumbnail URLs
        $mediaUrl = null;
        $thumbUrl = null;

        if (!empty($item->content_media_url)) {
            $mediaUrl = $item->content_media_url;
        } elseif (!empty($item->asset_file_path)) {
            $mediaUrl = Str::startsWith($item->asset_file_path, ['http://', 'https://'])
                ? $item->asset_file_path
                : (Storage::disk('public')->exists($item->asset_file_path) ? Storage::disk('public')->url($item->asset_file_path) : '/storage/' . ltrim($item->asset_file_path, '/'));
        } elseif (!empty($resMeta['image_url'])) {
            $mediaUrl = $resMeta['image_url'];
        } elseif (!empty($resMeta['video_url'])) {
            $mediaUrl = $resMeta['video_url'];
        } elseif (!empty($resMeta['url'])) {
            $mediaUrl = $resMeta['url'];
        } elseif (!empty($resMeta['output_url'])) {
            $mediaUrl = $resMeta['output_url'];
        } elseif (!empty($resMeta['result']['image_url'])) {
            $mediaUrl = $resMeta['result']['image_url'];
        } elseif (!empty($resMeta['result']['video_url'])) {
            $mediaUrl = $resMeta['result']['video_url'];
        }

        if (!empty($item->asset_thumbnail_path)) {
            $thumbUrl = Str::startsWith($item->asset_thumbnail_path, ['http://', 'https://'])
                ? $item->asset_thumbnail_path
                : (Storage::disk('public')->exists($item->asset_thumbnail_path) ? Storage::disk('public')->url($item->asset_thumbnail_path) : '/storage/' . ltrim($item->asset_thumbnail_path, '/'));
        } elseif (!empty($resMeta['thumbnail_url'])) {
            $thumbUrl = $resMeta['thumbnail_url'];
        } elseif (!empty($resMeta['result']['thumbnail_url'])) {
            $thumbUrl = $resMeta['result']['thumbnail_url'];
        } else {
            $thumbUrl = $mediaUrl;
        }

        // Resolve Prompts
        $prompt = $item->prompt_text
            ?? ($reqMeta['prompt'] ?? ($reqMeta['input']['prompt'] ?? ($resMeta['prompt'] ?? 'N/A')));

        $originalPrompt = $params['original_prompt'] ?? ($reqMeta['original_prompt'] ?? null);
        $enhancedPrompt = $params['enhanced_prompt'] ?? ($reqMeta['enhanced_prompt'] ?? null);
        $negativePrompt = $item->negative_prompt_text ?? ($reqMeta['negative_prompt'] ?? null);

        // Parameters
        $style = $params['selected_style'] ?? ($params['style'] ?? ($reqMeta['style'] ?? 'Standard'));
        $aspectRatio = $params['aspect_ratio'] ?? ($reqMeta['aspect_ratio'] ?? '1:1');
        $generationMode = $reqMeta['generation_mode'] ?? ($reqMeta['input_mode'] ?? ($reqMeta['mode'] ?? ($item->generation_type ?: 'Direct AI Generation')));
        $resolution = $reqMeta['resolution'] ?? ($params['resolution'] ?? 'Standard (1080p)');
        $durationSeconds = $reqMeta['duration_seconds'] ?? ($params['duration_seconds'] ?? null);
        $generateAudio = isset($reqMeta['generate_audio']) ? (bool) $reqMeta['generate_audio'] : null;

        $item->media_kind = $mediaKind;
        $item->media_url = $mediaUrl;
        $item->thumb_url = $thumbUrl;
        $item->prompt = $prompt;
        $item->original_prompt = $originalPrompt;
        $item->enhanced_prompt = $enhancedPrompt;
        $item->negative_prompt = $negativePrompt;
        $item->style = $style;
        $item->aspect_ratio = $aspectRatio;
        $item->generation_mode = $generationMode;
        $item->resolution = $resolution;
        $item->duration_seconds = $durationSeconds;
        $item->generate_audio = $generateAudio;
        $item->req_meta = $reqMeta;
        $item->res_meta = $resMeta;

        return $item;
    }

    public function aiRequests(Request $request)
    {
        $tab = $request->query('tab', 'image');
        $q = trim((string) $request->query('q'));
        $status = $request->query('status');

        $query = DB::table('ai_generations');

        if ($tab === 'video') {
            $query->leftJoin('ai_models', 'ai_models.id', '=', 'ai_generations.model_id')
                ->where(function ($w) {
                    $w->where('ai_generations.generation_type', 'like', '%video%')
                      ->orWhere('ai_models.model_type', 'video');
                });
        } else {
            $query->leftJoin('ai_models', 'ai_models.id', '=', 'ai_generations.model_id')
                ->where(function ($w) {
                    $w->where('ai_generations.generation_type', 'like', '%image%')
                      ->orWhere('ai_models.model_type', 'image')
                      ->orWhere(function ($ow) {
                          $ow->where('ai_generations.generation_type', 'not like', '%video%')
                             ->where(function ($mw) {
                                 $mw->where('ai_models.model_type', '!=', 'video')
                                    ->orWhereNull('ai_models.model_type');
                             });
                      });
                });
        }

        if ($q !== '') {
            $query->leftJoin('businesses', 'businesses.id', '=', 'ai_generations.business_id')
                ->leftJoin('branches', 'branches.id', '=', 'ai_generations.branch_id')
                ->leftJoin('users', 'users.id', '=', 'ai_generations.user_id')
                ->leftJoin('ai_providers', 'ai_providers.id', '=', 'ai_generations.provider_id')
                ->where(function ($sq) use ($q) {
                    $sq->where('businesses.name', 'like', "%{$q}%")
                       ->orWhere('branches.name', 'like', "%{$q}%")
                       ->orWhere('users.name', 'like', "%{$q}%")
                       ->orWhere('users.email', 'like', "%{$q}%")
                       ->orWhere('ai_providers.name', 'like', "%{$q}%")
                       ->orWhere('ai_models.name', 'like', "%{$q}%")
                       ->orWhere('ai_generations.public_id', 'like', "%{$q}%")
                       ->orWhere('ai_generations.generation_type', 'like', "%{$q}%");
                });
        }

        if ($status && in_array($status, ['completed', 'processing', 'queued', 'failed', 'pending'], true)) {
            $query->where('ai_generations.status', $status);
        }

        // Lightweight Deferred Pagination: Only paginate IDs first to eliminate MySQL 1038 sort buffer memory error
        $items = $query->select('ai_generations.id')
            ->latest('ai_generations.created_at')
            ->paginate(20)
            ->withQueryString();

        $ids = $items->pluck('id')->all();

        if (!empty($ids)) {
            // Hydrate all columns, joins, and asset/prompt subqueries for only the 20 paginated IDs
            $records = DB::table('ai_generations')
                ->leftJoin('businesses', 'businesses.id', '=', 'ai_generations.business_id')
                ->leftJoin('branches', 'branches.id', '=', 'ai_generations.branch_id')
                ->leftJoin('users', 'users.id', '=', 'ai_generations.user_id')
                ->leftJoin('leads', 'leads.id', '=', 'ai_generations.lead_id')
                ->leftJoin('ai_providers', 'ai_providers.id', '=', 'ai_generations.provider_id')
                ->leftJoin('ai_models', 'ai_models.id', '=', 'ai_generations.model_id')
                ->whereIn('ai_generations.id', $ids)
                ->select([
                    'ai_generations.*',
                    'businesses.name as business_name',
                    'businesses.public_id as business_public_id',
                    'branches.name as branch_name',
                    'branches.public_id as branch_public_id',
                    'users.name as user_name',
                    'users.email as user_email',
                    'users.public_id as user_public_id',
                    'leads.first_name as lead_first_name',
                    'leads.last_name as lead_last_name',
                    'leads.mobile as lead_phone',
                    'ai_providers.name as provider_name',
                    'ai_models.name as model_name',
                    'ai_models.model_type as model_type',
                ])
                ->selectSub(DB::table('generated_assets')->whereColumn('ai_generation_id', 'ai_generations.id')->select('file_path')->limit(1), 'asset_file_path')
                ->selectSub(DB::table('generated_assets')->whereColumn('ai_generation_id', 'ai_generations.id')->select('thumbnail_path')->limit(1), 'asset_thumbnail_path')
                ->selectSub(DB::table('generated_assets')->whereColumn('ai_generation_id', 'ai_generations.id')->select('asset_type')->limit(1), 'asset_type')
                ->selectSub(DB::table('content_prompts')->whereColumn('ai_generation_id', 'ai_generations.id')->select('prompt')->limit(1), 'prompt_text')
                ->selectSub(DB::table('content_prompts')->whereColumn('ai_generation_id', 'ai_generations.id')->select('negative_prompt')->limit(1), 'negative_prompt_text')
                ->selectSub(DB::table('content_prompts')->whereColumn('ai_generation_id', 'ai_generations.id')->select('parameters')->limit(1), 'prompt_parameters')
                ->selectSub(DB::table('ai_generation_contents')->whereColumn('ai_generation_id', 'ai_generations.id')->whereIn('content_type', ['image_url', 'video_url', 'result_url', 'media_url'])->select('content')->limit(1), 'content_media_url')
                ->get()
                ->keyBy('id');

            // Preserve the sorted ID order
            $hydrated = collect($ids)->map(fn ($id) => $records->get($id))->filter()->values();
            $items->setCollection($hydrated);
        }

        $items->getCollection()->transform(fn ($item) => $this->formatGenerationRecord($item));

        $imageCount = DB::table('ai_generations')
            ->leftJoin('ai_models', 'ai_models.id', '=', 'ai_generations.model_id')
            ->where(function ($w) {
                $w->where('ai_generations.generation_type', 'like', '%image%')
                  ->orWhere('ai_models.model_type', 'image')
                  ->orWhere(function ($ow) {
                      $ow->where('ai_generations.generation_type', 'not like', '%video%')
                         ->where(function ($mw) {
                             $mw->where('ai_models.model_type', '!=', 'video')
                                ->orWhereNull('ai_models.model_type');
                         });
                  });
            })
            ->count();

        $videoCount = DB::table('ai_generations')
            ->leftJoin('ai_models', 'ai_models.id', '=', 'ai_generations.model_id')
            ->where(function ($w) {
                $w->where('ai_generations.generation_type', 'like', '%video%')
                  ->orWhere('ai_models.model_type', 'video');
            })
            ->count();

        $stats = [
            'total' => DB::table('ai_generations')->count(),
            'images' => $imageCount,
            'videos' => $videoCount,
            'completed' => DB::table('ai_generations')->where('status', 'completed')->count(),
            'processing' => DB::table('ai_generations')->whereIn('status', ['processing', 'queued'])->count(),
            'failed' => DB::table('ai_generations')->where('status', 'failed')->count(),
            'credits' => (int) DB::table('ai_generations')->sum('credits_charged'),
        ];

        return view('admin-panel.operations.ai-requests-index', compact('items', 'tab', 'q', 'status', 'stats'));
    }

    public function aiRequestShow(string $id)
    {
        $item = DB::table('ai_generations')
            ->leftJoin('businesses', 'businesses.id', '=', 'ai_generations.business_id')
            ->leftJoin('branches', 'branches.id', '=', 'ai_generations.branch_id')
            ->leftJoin('users', 'users.id', '=', 'ai_generations.user_id')
            ->leftJoin('leads', 'leads.id', '=', 'ai_generations.lead_id')
            ->leftJoin('ai_providers', 'ai_providers.id', '=', 'ai_generations.provider_id')
            ->leftJoin('ai_models', 'ai_models.id', '=', 'ai_generations.model_id')
            ->where(is_numeric($id) ? 'ai_generations.id' : 'ai_generations.public_id', $id)
            ->select([
                'ai_generations.*',
                'businesses.name as business_name',
                'businesses.public_id as business_public_id',
                'businesses.email as business_email',
                'businesses.phone as business_phone',
                'branches.name as branch_name',
                'branches.public_id as branch_public_id',
                'branches.code as branch_code',
                'users.name as user_name',
                'users.email as user_email',
                'users.mobile as user_mobile',
                'users.public_id as user_public_id',
                'users.platform_role',
                'leads.first_name as lead_first_name',
                'leads.last_name as lead_last_name',
                'leads.mobile as lead_phone',
                'leads.email as lead_email',
                'ai_providers.name as provider_name',
                'ai_models.name as model_name',
                'ai_models.model_type as model_type',
            ])
            ->selectSub(DB::table('generated_assets')->whereColumn('ai_generation_id', 'ai_generations.id')->select('file_path')->limit(1), 'asset_file_path')
            ->selectSub(DB::table('generated_assets')->whereColumn('ai_generation_id', 'ai_generations.id')->select('thumbnail_path')->limit(1), 'asset_thumbnail_path')
            ->selectSub(DB::table('generated_assets')->whereColumn('ai_generation_id', 'ai_generations.id')->select('asset_type')->limit(1), 'asset_type')
            ->selectSub(DB::table('content_prompts')->whereColumn('ai_generation_id', 'ai_generations.id')->select('prompt')->limit(1), 'prompt_text')
            ->selectSub(DB::table('content_prompts')->whereColumn('ai_generation_id', 'ai_generations.id')->select('negative_prompt')->limit(1), 'negative_prompt_text')
            ->selectSub(DB::table('content_prompts')->whereColumn('ai_generation_id', 'ai_generations.id')->select('parameters')->limit(1), 'prompt_parameters')
            ->selectSub(DB::table('ai_generation_contents')->whereColumn('ai_generation_id', 'ai_generations.id')->whereIn('content_type', ['image_url', 'video_url', 'result_url', 'media_url'])->select('content')->limit(1), 'content_media_url')
            ->first();

        abort_unless($item, 404);

        $record = $this->formatGenerationRecord($item);

        $scheduledJob = DB::table('scheduled_jobs')
            ->where('business_id', $item->business_id)
            ->where(function ($w) use ($item) {
                $w->where('reference_id', $item->id)
                  ->orWhere('reference_id', $item->public_id);
            })
            ->first();

        $audit = DB::table('ai_generation_audits')
            ->where('ai_generation_id', $item->id)
            ->first();

        if ($audit) {
            if (($record->prompt === 'N/A' || empty($record->prompt)) && !empty($audit->prompt_text)) {
                $record->prompt = $audit->prompt_text;
            }
            if (!empty($audit->error_message)) {
                $record->error_message = $audit->error_message;
            }
        }

        return view('admin-panel.operations.ai-requests-show', compact('record', 'scheduledJob', 'audit'));
    }

    public function aiRequestDestroy(Request $request, string $id)
    {
        $gen = DB::table('ai_generations')
            ->where(is_numeric($id) ? 'id' : 'public_id', $id)
            ->first();

        abort_unless($gen, 404);

        DB::transaction(function () use ($request, $gen) {
            DB::table('ai_generation_contents')->where('ai_generation_id', $gen->id)->delete();
            DB::table('content_prompts')->where('ai_generation_id', $gen->id)->update(['ai_generation_id' => null]);
            DB::table('generated_assets')->where('ai_generation_id', $gen->id)->delete();
            DB::table('ai_generations')->where('id', $gen->id)->delete();

            $this->audit->record($request, 'platform.ai_generation.delete', 'AiGeneration', $gen->public_id, (array) $gen, [], 'Deleted AI generation record');
        });

        return redirect()->route('platform-admin.ai-requests.index')
            ->with('success', "AI generation record ({$gen->public_id}) was successfully deleted.");
    }
}
