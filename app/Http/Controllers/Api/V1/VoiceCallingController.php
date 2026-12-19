<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Jobs\SendObdBatch;
use App\Models\Business;
use App\Services\Auth\RbacService;
use App\Services\Voice\ObdAi;
use App\Services\Voice\ObdAudience;
use App\Services\Voice\ObdAudio;
use App\Services\Voice\ObdDoNotCall;
use App\Services\Voice\ObdGateway;
use App\Services\Voice\ObdInsights;
use App\Services\Voice\ObdOutcomes;
use App\Services\Voice\ObdReports;
use App\Services\Voice\ObdScriptWriter;
use App\Services\Voice\ObdSpeech;
use App\Support\ApiResponse;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * AI Calling: scripts written and voiced by AI, campaigns registered with the HSPSMS voice service, audiences
 * from the CRM, scheduled sends and retries, live progress, outcomes, call history and AI insights.
 */
class VoiceCallingController extends Controller
{
    private const TZ = 'Asia/Kolkata';

    private const ANSWERED = ['interested', 'callback', 'answered', 'opt_out'];

    public function __construct(private ObdGateway $gateway, private RbacService $rbac) {}

    private function can(Request $request, string $action): bool
    {
        $permissions = (array) $request->attributes->get('business_permissions', []);
        $membership = $request->attributes->get('business_membership');
        $branch = $request->attributes->get('branch');
        if ($membership && $branch && ! in_array('*', $permissions, true)) {
            $permissions = $this->rbac->effectivePermissions($request->user()->id,
                $request->attributes->get('business')->id, $membership->role_id, $branch->id);
        }
        if ($action === 'approve') {
            return in_array('*', $permissions, true) || in_array('voice.approve', $permissions, true);
        }

        return $this->rbac->allows($permissions, 'voice.'.$action);
    }

    private function authorizeVoice(Request $request, string $action = 'view'): void
    {
        abort_unless($this->can($request, $action), 403, 'Your role does not allow this voice calling action.');
    }

    private function admin(Request $request): bool
    {
        return in_array('*', (array) $request->attributes->get('business_permissions', []), true);
    }

    private function assignedBranches(Request $request): array
    {
        return DB::table('branch_user')->where('business_user_id', $request->attributes->get('business_membership')?->business_user_id)
            ->pluck('branch_id')->all();
    }

    private function scope(Request $request, string $table): Builder
    {
        $query = DB::table($table)->where("$table.business_id", $request->attributes->get('business')->id);
        $branch = $request->attributes->get('branch');
        if ($branch) {
            $query->where("$table.branch_id", $branch->id);
        }
        if (! $this->admin($request)) {
            $query->where("$table.created_by", $request->user()->id);
            $branches = $this->assignedBranches($request);
            if ($branches) {
                $query->whereIn("$table.branch_id", $branches);
            }
        }

        return $query;
    }

    private function identity(Request $request): array
    {
        $branch = $request->attributes->get('branch');
        if (! $this->admin($request) && $this->assignedBranches($request)) {
            abort_unless($branch, 422, 'Select one of your assigned branches.');
        }

        return ['business_id' => $request->attributes->get('business')->id, 'branch_id' => $branch?->id, 'created_by' => $request->user()->id];
    }

    private function businessId(Request $request): int
    {
        return (int) $request->attributes->get('business')->id;
    }

    private function calls(Request $request): Builder
    {
        return DB::table('obd_recipients')->whereIn('campaign_id', $this->scope($request, 'obd_campaigns')->select('obd_campaigns.id'));
    }

    private function realtime(Request $request): ?array
    {
        if (config('broadcasting.default') !== 'reverb') {
            return null;
        }

        return ['key' => config('broadcasting.connections.reverb.key'), 'endpoint' => config('reverb.public_url'),
            'port' => (int) config('broadcasting.connections.reverb.options.port'),
            'channel' => 'private-voice.business.'.$request->attributes->get('business')->public_id];
    }

    public function overview(Request $request, ObdAi $ai, ObdSpeech $speech)
    {
        $this->authorizeVoice($request);
        $calls = $this->calls($request);
        $reported = (clone $calls)->where('status', 'reported');
        $todayStart = now(self::TZ)->startOfDay()->setTimezone(config('app.timezone'));
        $today = (clone $calls)->where('obd_recipients.updated_at', '>=', $todayStart);
        $campaigns = $this->scope($request, 'obd_campaigns');

        return ApiResponse::success([
            'configured' => $this->gateway->ready(), 'setup' => $this->gateway->readiness(),
            'ai' => ['script' => $ai->configured(), 'voice' => $speech->configured(), 'voice_provider' => $speech->provider()],
            'can_manage' => $this->can($request, 'manage'), 'can_approve' => $this->can($request, 'approve'),
            'timezone' => self::TZ, 'app_timezone' => (string) config('app.timezone'), 'max_audio_seconds' => ObdAudio::maxSeconds(), 'provider_batch_limit' => 500,
            'max_recipients' => ObdAudience::MAX_RECIPIENTS, 'retry_max_attempts' => (int) config('obd.retry.max_attempts', 3),
            'approval_note' => 'Template approval is an internal workspace review. HSPSMS template-approval API is not provided in the supplied documentation.',
            'report_note' => 'Call outcomes and charges are updated from provider delivery reports; accepted does not mean answered.',
            'realtime' => $this->realtime($request),
            'stats' => [
                'templates' => $this->scope($request, 'obd_templates')->count(),
                'campaigns' => (clone $campaigns)->count(),
                'active_campaigns' => (clone $campaigns)->where('status', 'ready')->where('end_date', '>=', now(self::TZ)->toDateString())->count(),
                'recipients' => (clone $calls)->count(),
                'reported' => (clone $calls)->whereNotNull('dlr_received_at')->count(),
                'answered' => (clone $reported)->whereIn('outcome', self::ANSWERED)->count(),
                'interested' => (clone $reported)->where('outcome', 'interested')->count(),
                'callbacks' => (clone $reported)->where('outcome', 'callback')->count(),
                'opt_outs' => (clone $reported)->where('outcome', 'opt_out')->count(),
                'awaiting_report' => (clone $calls)->where('status', 'accepted')->count(),
                'in_queue' => (clone $calls)->whereIn('status', ['queued', 'submitting'])->count(),
                'scheduled' => DB::table('obd_batches')->whereIn('campaign_id', (clone $campaigns)->select('obd_campaigns.id'))->where('status', 'scheduled')->count(),
                'retries' => (clone $calls)->where('attempt', '>', 1)->count(),
                'needs_review' => (clone $calls)->where('status', 'unknown')->count(),
                'do_not_call' => DB::table('obd_do_not_call')->where('business_id', $this->businessId($request))->count(),
                'today_calls' => (clone $today)->whereNotIn('status', ['queued', 'cancelled'])->count(),
                'today_answered' => (clone $today)->whereIn('outcome', self::ANSWERED)->count(),
                'bill_seconds' => (int) (clone $calls)->sum('bill_sec'), 'provider_credits' => (float) (clone $calls)->sum('total_credit'),
            ],
            'status_breakdown' => (clone $calls)->selectRaw('status, count(*) as total')->groupBy('status')->get(),
            'outcome_breakdown' => (clone $reported)->selectRaw('outcome, count(*) as total')->groupBy('outcome')->get(),
            'dtmf_breakdown' => (clone $calls)->whereNotNull('user_input')->where('user_input', '!=', '')
                ->selectRaw('user_input, count(*) as total')->groupBy('user_input')->get(),
            'daily' => $this->daily($calls),
            'outcome_labels' => ObdOutcomes::LABELS,
        ], 'Voice calling workspace loaded');
    }

    /** Calls and answers per day for the last 14 days (IST), for the overview chart. */
    private function daily(Builder $calls): array
    {
        $from = now(self::TZ)->subDays(13)->startOfDay();
        $rows = (clone $calls)->where('obd_recipients.updated_at', '>=', $from->copy()->setTimezone(config('app.timezone')))
            ->whereNotIn('status', ['queued', 'cancelled'])->get(['updated_at', 'outcome']);
        $days = [];
        for ($i = 0; $i < 14; $i++) {
            $days[$from->copy()->addDays($i)->toDateString()] = ['calls' => 0, 'answered' => 0];
        }
        foreach ($rows as $row) {
            $day = CarbonImmutable::parse($row->updated_at, config('app.timezone'))->setTimezone(self::TZ)->toDateString();
            if (isset($days[$day])) {
                $days[$day]['calls']++;
                if (in_array($row->outcome, self::ANSWERED, true)) {
                    $days[$day]['answered']++;
                }
            }
        }

        return collect($days)->map(fn ($v, $day) => ['date' => $day] + $v)->values()->all();
    }

    /** What the studio can do: the AI script writer, the AI voices and the languages. */
    public function voices(Request $request, ObdAi $ai, ObdSpeech $speech)
    {
        $this->authorizeVoice($request);

        return ApiResponse::success([
            'script_ai' => $ai->configured(), 'voice_ai' => $speech->configured(), 'provider' => $speech->provider(), 'model' => $speech->model(),
            'voices' => $speech->voices(), 'default_voice' => $speech->defaultVoice(),
            'languages' => collect(ObdSpeech::LANGUAGES)->map(fn ($label, $code) => ['code' => $code, 'label' => $label])->values()->all(),
            'goals' => collect(ObdScriptWriter::GOALS)->map(fn ($label, $code) => ['code' => $code, 'label' => $label])->values()->all(),
            'tones' => collect(ObdScriptWriter::TONES)->map(fn ($label, $code) => ['code' => $code, 'label' => $label])->values()->all(),
            'default_key_actions' => ObdOutcomes::DEFAULT_KEY_ACTIONS, 'key_outcomes' => ObdOutcomes::KEY_OUTCOMES,
            'max_audio_seconds' => ObdAudio::maxSeconds(),
        ]);
    }

    public function draftScript(Request $request, ObdScriptWriter $writer, ObdAi $ai)
    {
        $this->authorizeVoice($request, 'manage');
        $data = $request->validate([
            'goal' => ['required', Rule::in(array_keys(ObdScriptWriter::GOALS))], 'details' => 'required|string|min:10|max:1500',
            'language' => ['required', Rule::in(array_keys(ObdSpeech::LANGUAGES))], 'tone' => ['required', Rule::in(array_keys(ObdScriptWriter::TONES))],
            'keypress' => 'required|boolean', 'key_actions' => 'nullable|array|max:12', 'key_actions.*.key' => 'required|string|max:1',
            'key_actions.*.label' => 'nullable|string|max:40', 'key_actions.*.outcome' => ['nullable', Rule::in(ObdOutcomes::KEY_OUTCOMES)],
        ]);
        abort_unless($ai->configured(), 422, 'The AI script writer is not configured on this server. You can still type the script yourself.');
        $identity = $this->identity($request);
        $business = Business::findOrFail($identity['business_id']);
        try {
            $draft = $writer->draft($business, $identity['branch_id'], $identity['created_by'], $data);
        } catch (\RuntimeException $error) {
            return ApiResponse::error($error->getMessage(), 'VOICE_SCRIPT_UNAVAILABLE', 503);
        }

        return ApiResponse::success($draft, 'Script drafted');
    }

    /** The AI voice reads the script and the recording is saved as a template for workspace review. */
    public function generateTemplate(Request $request, ObdSpeech $speech)
    {
        $this->authorizeVoice($request, 'manage');
        $data = $request->validate(['name' => 'required|string|max:120', 'script' => 'required|string|min:5|max:1200',
            'voice' => 'nullable|string|max:60', 'language' => ['required', Rule::in(array_keys(ObdSpeech::LANGUAGES))]]);
        abort_unless($speech->configured(), 422, 'AI voice is not configured on this server. Upload a recording instead.');
        $identity = $this->identity($request);
        try {
            $audio = $speech->record($identity['business_id'], $data['script'], $data['voice'] ?? null, $data['language']);
        } catch (ValidationException $error) {
            throw $error;
        } catch (\Throwable $error) {
            report($error);

            return ApiResponse::error('The AI voice could not record this script just now. Please try again.', 'VOICE_TTS_FAILED', 503);
        }
        $publicId = (string) Str::ulid();
        try {
            DB::table('obd_templates')->insert($identity + [
                'public_id' => $publicId, 'name' => $data['name'], 'script' => trim($data['script']), 'audio_path' => $audio['path'],
                'duration_seconds' => $audio['duration'], 'status' => 'pending_review', 'source' => 'ai_voice', 'voice' => $audio['voice'],
                'language' => $data['language'], 'created_at' => now(), 'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($audio['path']);
            throw $e;
        }

        return ApiResponse::success(['public_id' => $publicId, 'name' => $data['name'], 'status' => 'pending_review', 'source' => 'ai_voice', 'duration_seconds' => $audio['duration'],
            'voice' => $audio['voice'], 'language' => $data['language'], 'provider' => $audio['provider'], 'audio_url' => Storage::disk('public')->url($audio['path'])],
            'AI voice recorded and submitted for workspace review', 201);
    }

    public function templates(Request $request)
    {
        $this->authorizeVoice($request);
        $page = $this->scope($request, 'obd_templates')->latest('id')->paginate(20);
        $page->through(fn ($row) => (array) $row + ['audio_url' => Storage::disk('public')->url($row->audio_path)]);

        return ApiResponse::success($page->toArray());
    }

    public function upload(Request $request, ObdAudio $audio)
    {
        $this->authorizeVoice($request, 'manage');
        $data = $request->validate(['name' => 'required|string|max:120', 'script' => 'nullable|string|max:4000',
            'audio' => 'required|file|mimes:mp3,wav|max:10240']);
        $identity = $this->identity($request);
        $duration = $audio->duration($request->file('audio'));
        $path = $request->file('audio')->store('obd-audio/'.$identity['business_id'], 'public');
        abort_unless($path, 500, 'Unable to store recording.');
        try {
            $publicId = (string) Str::ulid();
            DB::table('obd_templates')->insert($identity + [
                'public_id' => $publicId, 'name' => $data['name'], 'script' => $data['script'] ?? null,
                'audio_path' => $path, 'duration_seconds' => $duration, 'status' => 'pending_review', 'source' => 'upload',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($path);
            throw $e;
        }

        return ApiResponse::success(['public_id' => $publicId, 'status' => 'pending_review'], 'Recording submitted for workspace review', 201);
    }

    public function review(Request $request, string $business, string $template)
    {
        $this->authorizeVoice($request, 'approve');
        $data = $request->validate(['status' => ['required', Rule::in(['approved', 'rejected'])], 'note' => 'nullable|string|max:1000']);
        $row = $this->scope($request, 'obd_templates')->where('public_id', $template)->first();
        abort_unless($row, 404);
        abort_unless($row->status === 'pending_review', 409, 'This recording has already been reviewed. Upload a new recording to change it.');
        DB::table('obd_templates')->where('id', $row->id)->where('status', 'pending_review')->update([
            'status' => $data['status'], 'review_note' => $data['note'] ?? null, 'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(), 'updated_at' => now(),
        ]);

        return ApiResponse::success(['status' => $data['status']], 'Workspace review saved');
    }

    private function campaignRow(object $row): array
    {
        $calls = DB::table('obd_recipients')->where('campaign_id', $row->id);

        // array_merge so the decoded key_actions replace the raw JSON column.
        return array_merge((array) $row, [
            'key_actions' => json_decode($row->key_actions ?? '[]', true) ?: [],
            'has_insights' => filled($row->ai_insights),
            'expired' => $row->end_date < now(self::TZ)->toDateString(),
            'counts' => [
                'recipients' => (clone $calls)->count(), 'reported' => (clone $calls)->where('status', 'reported')->count(),
                'answered' => (clone $calls)->whereIn('outcome', self::ANSWERED)->count(), 'interested' => (clone $calls)->where('outcome', 'interested')->count(),
                'callback' => (clone $calls)->where('outcome', 'callback')->count(), 'awaiting' => (clone $calls)->whereIn('status', ['queued', 'submitting', 'accepted'])->count(),
                'scheduled_batches' => DB::table('obd_batches')->where('campaign_id', $row->id)->where('status', 'scheduled')->count(),
            ],
        ]);
    }

    public function campaigns(Request $request)
    {
        $this->authorizeVoice($request);
        $data = $request->validate(['status' => 'nullable|string|max:30', 'q' => 'nullable|string|max:120']);
        $page = $this->scope($request, 'obd_campaigns')
            ->when(! empty($data['status']), fn ($q) => $q->where('status', $data['status']))
            ->when(! empty($data['q']), fn ($q) => $q->where('name', 'like', '%'.$data['q'].'%'))
            ->latest('id')->paginate(20);
        $page->through(fn ($row) => $this->campaignRow($row));

        return ApiResponse::success($page->toArray());
    }

    public function create(Request $request)
    {
        $this->authorizeVoice($request, 'manage');
        $data = $request->validate(['name' => 'required|string|max:120', 'description' => 'nullable|string|max:1000',
            'goal' => ['nullable', Rule::in(array_keys(ObdScriptWriter::GOALS))],
            'template_id' => 'required|string|size:26', 'submenu_template_id' => 'nullable|string|size:26', 'is_dtmf' => 'required|boolean',
            'key_actions' => 'nullable|array|max:12', 'key_actions.*.key' => 'required|string|max:1', 'key_actions.*.label' => 'nullable|string|max:40',
            'key_actions.*.outcome' => ['nullable', Rule::in(ObdOutcomes::KEY_OUTCOMES)],
            'retry_max_attempts' => 'nullable|integer|min:1|max:'.max(1, (int) config('obd.retry.max_attempts', 3)),
            'retry_after_minutes' => 'nullable|integer|min:'.(int) config('obd.retry.min_minutes', 15).'|max:1440',
            'start_date' => 'required|date_format:Y-m-d|after_or_equal:today',
            'end_date' => 'required|date_format:Y-m-d|after_or_equal:start_date', 'start_time' => 'required|date_format:H:i:s',
            'additional_params' => 'nullable|array|max:20', 'additional_params.*' => 'nullable|string|max:250']);
        $identity = $this->identity($request);
        foreach (['template_id', 'submenu_template_id'] as $field) {
            if (empty($data[$field])) {
                $data[$field] = null;

                continue;
            }
            $template = $this->scope($request, 'obd_templates')->where('public_id', $data[$field])->where('status', 'approved')->first();
            abort_unless($template && $template->branch_id === $identity['branch_id'], 422, 'Select an approved template from the same branch scope.');
            $data[$field] = $template->id;
        }
        abort_if(! $data['is_dtmf'] && $data['submenu_template_id'], 422, 'Enable DTMF to use a follow-up recording.');
        $keyActions = $data['is_dtmf'] ? (ObdOutcomes::sanitizeKeyActions($data['key_actions'] ?? null) ?: ObdOutcomes::DEFAULT_KEY_ACTIONS) : [];
        $publicId = (string) Str::ulid();
        DB::table('obd_campaigns')->insert($identity + [
            'public_id' => $publicId, 'name' => $data['name'], 'description' => $data['description'] ?? null, 'goal' => $data['goal'] ?? null,
            'template_id' => $data['template_id'], 'submenu_template_id' => $data['submenu_template_id'], 'is_dtmf' => $data['is_dtmf'],
            'key_actions' => json_encode($keyActions), 'retry_max_attempts' => (int) ($data['retry_max_attempts'] ?? 1),
            'retry_after_minutes' => (int) ($data['retry_after_minutes'] ?? 60),
            'start_date' => $data['start_date'], 'end_date' => $data['end_date'], 'start_time' => $data['start_time'],
            'additional_params' => empty($data['additional_params']) ? null : json_encode($data['additional_params']),
            'status' => 'draft', 'created_at' => now(), 'updated_at' => now(),
        ]);

        return ApiResponse::success($this->campaignRow(DB::table('obd_campaigns')->where('public_id', $publicId)->first()), 'Campaign draft saved', 201);
    }

    private function campaign(Request $request, string $id): object
    {
        $row = $this->scope($request, 'obd_campaigns')->where('public_id', $id)->first();
        abort_unless($row, 404, 'Campaign not found.');

        return $row;
    }

    public function show(Request $request, string $business, string $campaign, ObdInsights $insights)
    {
        $this->authorizeVoice($request);
        $row = $this->campaign($request, $campaign);
        $template = DB::table('obd_templates')->where('id', $row->template_id)->first();
        $submenu = $row->submenu_template_id ? DB::table('obd_templates')->where('id', $row->submenu_template_id)->first() : null;
        $templateData = fn ($t) => $t ? ['public_id' => $t->public_id, 'name' => $t->name, 'script' => $t->script, 'duration_seconds' => $t->duration_seconds,
            'source' => $t->source, 'voice' => $t->voice, 'language' => $t->language, 'audio_url' => Storage::disk('public')->url($t->audio_path)] : null;

        return ApiResponse::success($this->campaignRow($row) + [
            'template' => $templateData($template), 'submenu_template' => $templateData($submenu),
            'stats' => $insights->stats($row), 'insights' => $row->ai_insights ? json_decode($row->ai_insights, true) : null,
            'batches' => DB::table('obd_batches')->where('campaign_id', $row->id)->latest('id')->limit(10)->get()
                ->map(fn ($b) => array_merge((array) $b, ['audience' => json_decode($b->audience ?? 'null', true)]))->all(),
        ]);
    }

    public function insights(Request $request, string $business, string $campaign, ObdInsights $insights, ObdAi $ai)
    {
        $this->authorizeVoice($request, 'manage');
        abort_unless($ai->configured(), 422, 'AI insights need a configured AI chat provider.');
        $row = $this->campaign($request, $campaign);
        try {
            return ApiResponse::success($insights->generate($row, $request->user()->id), 'Insights ready');
        } catch (ValidationException $error) {
            throw $error;
        } catch (\RuntimeException $error) {
            return ApiResponse::error($error->getMessage(), 'VOICE_INSIGHTS_UNAVAILABLE', 503);
        }
    }

    public function register(Request $request, string $business, string $campaign)
    {
        $this->authorizeVoice($request, 'manage');
        abort_unless($this->gateway->ready(), 422, 'Voice calling setup is incomplete. Contact your administrator.');
        $row = $this->campaign($request, $campaign);
        if ($row->status === 'ready') {
            return ApiResponse::success($this->campaignRow($row));
        }
        abort_if($row->end_date < now(self::TZ)->toDateString(), 422, 'This campaign has expired.');
        abort_unless(DB::table('obd_campaigns')->where('id', $row->id)->where('status', 'draft')->update(['status' => 'registering', 'updated_at' => now()]), 409, 'This campaign is already being registered or needs support review.');
        try {
            $audio = DB::table('obd_templates')->find($row->template_id);
            $payload = ['campaign_name' => $row->name, 'is_dtmf' => (int) $row->is_dtmf,
                'audio_path' => Storage::disk('public')->url($audio->audio_path),
                'start_date' => $row->start_date, 'end_date' => $row->end_date, 'start_time' => $row->start_time];
            if ($row->additional_params) {
                $payload['additional_params'] = json_decode($row->additional_params, true);
            }
            if ($row->submenu_template_id) {
                $submenu = DB::table('obd_templates')->find($row->submenu_template_id);
                $payload['submenu_audio_path'] = Storage::disk('public')->url($submenu->audio_path);
            }
            $response = $this->gateway->create($payload);
            $id = data_get($response, 'data.campaign_id');
            if (! is_string($id) || $id === '' || strlen($id) > 255) {
                throw new \RuntimeException('Missing campaign ID');
            }
            DB::table('obd_campaigns')->where('id', $row->id)->update(['provider_campaign_id' => $id, 'status' => 'ready', 'updated_at' => now()]);
        } catch (\Throwable) {
            DB::table('obd_campaigns')->where('id', $row->id)->update(['status' => 'needs_review', 'error' => 'Provider confirmation is missing. Contact support before recreating this campaign.', 'updated_at' => now()]);

            return ApiResponse::error('Campaign registration could not be confirmed. Contact support before retrying.', 'OBD_CONFIRMATION_UNKNOWN', 502);
        }

        return ApiResponse::success($this->campaignRow($this->campaign($request, $campaign)), 'Campaign registered; no calls sent yet');
    }

    private function audienceRules(string $prefix = 'audience.'): array
    {
        $rules = [
            $prefix.'source' => ['nullable', Rule::in(ObdAudience::SOURCES)], $prefix.'numbers' => 'nullable|string|max:400000',
            $prefix.'statuses' => 'nullable|array|max:10', $prefix.'statuses.*' => 'string|max:30', $prefix.'lead_statuses' => 'nullable|array|max:20',
            $prefix.'lead_statuses.*' => 'string|max:60', $prefix.'branch_only' => 'nullable|boolean',
        ];
        if ($prefix !== '') {
            $rules[rtrim($prefix, '.')] = 'nullable|array';
        }

        return $rules;
    }

    /** How many people a customer or lead filter would call, before anything is queued. */
    public function audiencePreview(Request $request, ObdAudience $audience)
    {
        $this->authorizeVoice($request);
        $data = $request->validate($this->audienceRules(''));
        $identity = $this->identity($request);
        $data['numbers'] = $data['numbers'] ?? '';
        $data['source'] = $data['source'] ?? 'manual';

        return ApiResponse::success($audience->preview($identity['business_id'], $identity['branch_id'], $data) + [
            'customer_statuses' => DB::table('customers')->where('business_id', $identity['business_id'])->whereNull('deleted_at')
                ->selectRaw('lifecycle_status as code, count(*) as total')->groupBy('lifecycle_status')->orderByDesc('total')->get(),
            'lead_statuses' => DB::table('leads')->join('lead_statuses', 'lead_statuses.id', '=', 'leads.status_id')->where('leads.business_id', $identity['business_id'])->whereNull('leads.deleted_at')
                ->selectRaw('lead_statuses.code, lead_statuses.name, count(*) as total')->groupBy('lead_statuses.code', 'lead_statuses.name')->orderByDesc('total')->get(),
        ]);
    }

    public function push(Request $request, string $business, string $campaign, ObdAudience $audience)
    {
        $this->authorizeVoice($request, 'manage');
        $data = $request->validate(['numbers' => 'nullable|string|max:400000', 'request_key' => 'required|uuid', 'consent_confirmed' => 'accepted',
            'scheduled_at' => 'nullable|date_format:Y-m-d H:i'] + $this->audienceRules());
        $row = $this->campaign($request, $campaign);
        abort_unless($this->gateway->ready() && $row->status === 'ready', 422, 'Register the campaign and complete setup before calling.');
        abort_if($row->end_date < now(self::TZ)->toDateString(), 422, 'This campaign has expired.');
        $spec = $data['audience'] ?? [];
        if (empty($spec['source'])) {
            $spec = ['source' => 'manual', 'numbers' => $data['numbers'] ?? ''];
        }
        $scheduledAt = null;
        if (! empty($data['scheduled_at'])) {
            $scheduledAt = CarbonImmutable::createFromFormat('Y-m-d H:i', $data['scheduled_at'], self::TZ);
            abort_if($scheduledAt->lt(now()->subMinute()), 422, 'Choose a time in the future (India time).');
            abort_if($scheduledAt->toDateString() > $row->end_date, 422, 'The scheduled time must be on or before the campaign end date.');
        }
        $identity = $this->identity($request);
        $resolved = $audience->resolve($identity['business_id'], $identity['branch_id'], $spec);
        $recipients = $resolved['recipients'];
        if (! $recipients) {
            $reason = $resolved['skipped']['do_not_call'] ? 'Every number in this audience is on the do-not-call list.'
                : ($spec['source'] === 'manual' ? 'Enter valid 10-digit Indian mobile numbers, optionally prefixed with +91.' : 'No one matches this audience yet.');
            throw ValidationException::withMessages(['audience' => [$reason]]);
        }
        $batch = DB::transaction(function () use ($row, $data, $recipients, $resolved, $spec, $scheduledAt, $request) {
            DB::table('obd_campaigns')->where('id', $row->id)->lockForUpdate()->first();
            $existing = DB::table('obd_batches')->where('campaign_id', $row->id)->where('request_key', $data['request_key'])->first();
            if ($existing) {
                return $existing;
            }
            $id = DB::table('obd_batches')->insertGetId(['public_id' => (string) Str::ulid(), 'campaign_id' => $row->id,
                'request_key' => $data['request_key'], 'recipient_count' => count($recipients), 'skipped_count' => array_sum($resolved['skipped']),
                'created_by' => $request->user()->id, 'consent_confirmed_at' => now(), 'status' => $scheduledAt ? 'scheduled' : 'queued',
                'kind' => $scheduledAt ? 'scheduled' : 'manual', 'scheduled_at' => $scheduledAt?->setTimezone(config('app.timezone')),
                'audience' => json_encode(['source' => $resolved['source'], 'skipped' => $resolved['skipped']] + collect($spec)->only(['statuses', 'lead_statuses', 'branch_only'])->all()),
                'created_at' => now(), 'updated_at' => now()]);
            foreach (array_chunk($recipients, 500) as $chunk) {
                DB::table('obd_recipients')->insert(array_map(fn ($r) => ['batch_id' => $id, 'campaign_id' => $row->id, 'phone' => $r['phone'], 'name' => $r['name'],
                    'customer_id' => $r['customer_id'], 'lead_id' => $r['lead_id'], 'attempt' => 1, 'status' => 'queued', 'created_at' => now(), 'updated_at' => now()], $chunk));
            }
            if (! $scheduledAt) {
                SendObdBatch::dispatch($id)->afterCommit();
            }

            return DB::table('obd_batches')->find($id);
        });

        return ApiResponse::success((array) $batch + ['skipped' => $resolved['skipped']],
            $scheduledAt ? 'Calls scheduled for '.$scheduledAt->format('d M Y, H:i').' IST' : 'Calls queued in batches of up to 500', 202);
    }

    public function batches(Request $request, string $business, string $campaign)
    {
        $this->authorizeVoice($request);
        $row = $this->campaign($request, $campaign);
        $page = DB::table('obd_batches')->where('campaign_id', $row->id)->latest('id')->paginate(20);
        $page->through(fn ($b) => array_merge((array) $b, ['audience' => json_decode($b->audience ?? 'null', true),
            'accepted_count' => DB::table('obd_recipients')->where('batch_id', $b->id)->whereIn('status', ['accepted', 'reported'])->count()]));

        return ApiResponse::success($page->toArray());
    }

    public function cancel(Request $request, string $business, string $campaign, string $batch)
    {
        $this->authorizeVoice($request, 'manage');
        $row = $this->campaign($request, $campaign);
        DB::transaction(function () use ($row, $batch) {
            $item = DB::table('obd_batches')->where('campaign_id', $row->id)->where('public_id', $batch)->lockForUpdate()->first();
            abort_unless($item, 404);
            abort_unless(in_array($item->status, ['queued', 'scheduled'], true), 409, 'Only unsent queued or scheduled batches can be cancelled.');
            DB::table('obd_batches')->where('id', $item->id)->update(['status' => 'cancelled', 'updated_at' => now()]);
            DB::table('obd_recipients')->where('batch_id', $item->id)->where('status', 'queued')->update(['status' => 'cancelled', 'updated_at' => now()]);
        });

        return ApiResponse::success([], 'Queued calls cancelled');
    }

    private function reportQuery(Request $request, ?object $campaign = null): Builder
    {
        $data = $request->validate(['campaign' => 'nullable|string|size:26', 'status' => 'nullable|string|max:40', 'outcome' => 'nullable|string|max:30',
            'phone' => 'nullable|string|max:15', 'q' => 'nullable|string|max:120', 'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d|after_or_equal:from',
            'dtmf' => 'nullable|string|max:64', 'attempt' => 'nullable|integer|min:1|max:10']);
        $campaigns = $this->scope($request, 'obd_campaigns');
        if ($campaign) {
            $campaigns->where('obd_campaigns.id', $campaign->id);
        } elseif (! empty($data['campaign'])) {
            $campaigns->where('obd_campaigns.public_id', $data['campaign']);
        }

        return DB::table('obd_recipients')->whereIn('campaign_id', $campaigns->select('obd_campaigns.id'))
            ->select('obd_recipients.*')
            ->selectSub(DB::table('obd_campaigns')->select('provider_campaign_id')->whereColumn('id', 'obd_recipients.campaign_id'), 'provider_campaign_id')
            ->selectSub(DB::table('obd_campaigns')->select('name')->whereColumn('id', 'obd_recipients.campaign_id'), 'campaign_name')
            ->selectSub(DB::table('obd_campaigns')->select('public_id')->whereColumn('id', 'obd_recipients.campaign_id'), 'campaign_public_id')
            ->when(! empty($data['status']), fn ($q) => $q->where('status', $data['status']))
            ->when(! empty($data['outcome']), fn ($q) => $q->where('outcome', $data['outcome']))
            ->when(! empty($data['attempt']), fn ($q) => $q->where('attempt', (int) $data['attempt']))
            ->when(! empty($data['phone']), fn ($q) => $q->where('phone', 'like', '%'.$data['phone'].'%'))
            ->when(! empty($data['q']), fn ($q) => $q->where(fn ($w) => $w->where('phone', 'like', '%'.$data['q'].'%')->orWhere('name', 'like', '%'.$data['q'].'%')))
            ->when(isset($data['dtmf']) && $data['dtmf'] !== '', fn ($q) => $q->where('user_input', $data['dtmf']))
            ->when(! empty($data['from']), fn ($q) => $q->whereDate('obd_recipients.created_at', '>=', $data['from']))
            ->when(! empty($data['to']), fn ($q) => $q->whereDate('obd_recipients.created_at', '<=', $data['to']));
    }

    public function reports(Request $request)
    {
        $this->authorizeVoice($request);
        $page = $this->reportQuery($request)->latest('obd_recipients.id')->paginate(20);
        $page->through(fn ($row) => (array) $row + ['outcome_label' => ObdOutcomes::label($row->outcome)]);

        return ApiResponse::success($page->toArray());
    }

    public function campaignRecipients(Request $request, string $business, string $campaign)
    {
        $this->authorizeVoice($request);
        $row = $this->campaign($request, $campaign);
        $page = $this->reportQuery($request, $row)->latest('obd_recipients.id')->paginate(20);
        $page->through(fn ($r) => (array) $r + ['outcome_label' => ObdOutcomes::label($r->outcome)]);

        return ApiResponse::success($page->toArray());
    }

    /** One call in full: every attempt for the number, the provider events and the matching lead or customer. */
    public function call(Request $request, string $business, string $recipient)
    {
        $this->authorizeVoice($request);
        $row = $this->calls($request)->where('obd_recipients.id', (int) $recipient)->first();
        abort_unless($row, 404, 'Call not found.');
        $campaign = DB::table('obd_campaigns')->where('id', $row->campaign_id)->first();
        $template = DB::table('obd_templates')->where('id', $campaign->template_id)->first(['name', 'script', 'duration_seconds', 'audio_path', 'source', 'voice', 'language']);
        $submenu = $campaign->submenu_template_id ? DB::table('obd_templates')->where('id', $campaign->submenu_template_id)->first(['name', 'script', 'audio_path']) : null;
        $attempts = DB::table('obd_recipients')->where('campaign_id', $row->campaign_id)->where('phone', $row->phone)->orderBy('attempt')->orderBy('id')->get()
            ->map(fn ($a) => (array) $a + ['outcome_label' => ObdOutcomes::label($a->outcome)])->all();
        $keyActions = json_decode($campaign->key_actions ?? '[]', true) ?: [];
        $pressed = collect($keyActions)->firstWhere('key', (string) $row->user_input);
        $businessId = $this->businessId($request);
        $variants = [$row->phone, '91'.$row->phone, '+91'.$row->phone, '0'.$row->phone];
        $lead = DB::table('leads')->where('business_id', $businessId)->whereNull('deleted_at')
            ->when($row->lead_id, fn ($q) => $q->where('id', $row->lead_id), fn ($q) => $q->whereIn('mobile', $variants))->orderByDesc('id')->first(['public_id', 'id', 'first_name', 'last_name']);
        $customer = DB::table('customers')->where('business_id', $businessId)->whereNull('deleted_at')
            ->when($row->customer_id, fn ($q) => $q->where('id', $row->customer_id), fn ($q) => $q->whereIn('mobile', $variants))->orderByDesc('id')->first(['public_id', 'id', 'first_name', 'last_name']);

        return ApiResponse::success([
            'call' => (array) $row + ['outcome_label' => ObdOutcomes::label($row->outcome), 'pressed' => $pressed],
            'campaign' => ['public_id' => $campaign->public_id, 'name' => $campaign->name, 'key_actions' => $keyActions, 'is_dtmf' => (bool) $campaign->is_dtmf],
            // What the person heard: the recording and its script, then the follow-up after a keypress.
            'conversation' => array_values(array_filter([
                ['speaker' => 'ai', 'label' => 'Message played', 'text' => $template?->script, 'audio_url' => $template ? Storage::disk('public')->url($template->audio_path) : null, 'duration_seconds' => $template?->duration_seconds],
                filled($row->user_input) ? ['speaker' => 'customer', 'label' => 'Key pressed', 'text' => 'Pressed '.$row->user_input.($pressed ? ' · '.$pressed['label'] : '')] : null,
                filled($row->user_input) && $submenu ? ['speaker' => 'ai', 'label' => 'Follow-up played', 'text' => $submenu->script, 'audio_url' => Storage::disk('public')->url($submenu->audio_path)] : null,
            ])),
            'attempts' => $attempts,
            'events' => DB::table('obd_dlr_events')->whereIn('tracking_id', collect($attempts)->pluck('tracking_id')->filter()->all())->orderBy('id')->get()
                ->map(fn ($e) => ['received_at' => $e->received_at, 'processed_at' => $e->processed_at, 'payload' => collect(json_decode($e->payload, true))->except(['additional_params'])->all()])->all(),
            'lead' => $lead ? ['public_id' => $lead->public_id, 'id' => $lead->id, 'name' => trim($lead->first_name.' '.$lead->last_name)] : null,
            'customer' => $customer ? ['public_id' => $customer->public_id, 'id' => $customer->id, 'name' => trim($customer->first_name.' '.$customer->last_name)] : null,
        ]);
    }

    /** The live view: sends in progress, calls waiting for a report and the latest results. */
    public function live(Request $request)
    {
        $this->authorizeVoice($request);
        $campaigns = $this->scope($request, 'obd_campaigns');
        $calls = $this->calls($request);
        $campaignIds = (clone $campaigns)->select('obd_campaigns.id');
        $names = DB::table('obd_campaigns')->whereIn('id', (clone $campaignIds))->pluck('name', 'id');
        $active = DB::table('obd_batches')->whereIn('campaign_id', (clone $campaignIds))->whereIn('status', ['scheduled', 'queued', 'submitting'])->latest('id')->limit(20)->get()
            ->map(fn ($b) => (array) $b + ['campaign_name' => $names[$b->campaign_id] ?? '', 'sent_count' => DB::table('obd_recipients')->where('batch_id', $b->id)->whereIn('status', ['accepted', 'reported'])->count()])->all();
        $progress = (clone $calls)->whereIn('status', ['queued', 'submitting', 'accepted', 'reported'])
            ->where('obd_recipients.updated_at', '>=', now()->subDay())->selectRaw('campaign_id, status, count(*) as total')->groupBy('campaign_id', 'status')->get()
            ->groupBy('campaign_id')->map(fn ($rows, $id) => ['campaign_id' => $id, 'campaign_name' => $names[$id] ?? '',
                'counts' => $rows->mapWithKeys(fn ($r) => [$r->status => (int) $r->total])->all()])->values()->all();

        return ApiResponse::success([
            'at' => now()->toISOString(),
            'queue' => ['in_queue' => (clone $calls)->whereIn('status', ['queued', 'submitting'])->count(), 'awaiting_report' => (clone $calls)->where('status', 'accepted')->count(),
                'reported_last_hour' => (clone $calls)->where('status', 'reported')->where('dlr_received_at', '>=', now()->subHour())->count()],
            'active_batches' => $active, 'progress' => $progress,
            'recent' => (clone $calls)->whereNotIn('status', ['queued'])->orderByDesc('obd_recipients.updated_at')->limit(30)->get()
                ->map(fn ($r) => ['id' => $r->id, 'phone' => $r->phone, 'name' => $r->name, 'status' => $r->status, 'outcome' => $r->outcome, 'outcome_label' => ObdOutcomes::label($r->outcome),
                    'user_input' => $r->user_input, 'attempt' => $r->attempt, 'bill_sec' => $r->bill_sec, 'updated_at' => $r->updated_at, 'campaign_name' => $names[$r->campaign_id] ?? ''])->all(),
        ]);
    }

    public function doNotCall(Request $request)
    {
        $this->authorizeVoice($request);
        $data = $request->validate(['q' => 'nullable|string|max:15']);
        $page = DB::table('obd_do_not_call')->where('business_id', $this->businessId($request))
            ->when(! empty($data['q']), fn ($q) => $q->where('phone', 'like', '%'.$data['q'].'%'))->latest('id')->paginate(20);

        return ApiResponse::success($page->toArray());
    }

    public function addDoNotCall(Request $request, ObdDoNotCall $list)
    {
        $this->authorizeVoice($request, 'manage');
        $data = $request->validate(['numbers' => 'required|string|max:50000', 'note' => 'nullable|string|max:250']);
        $added = 0;
        $invalid = 0;
        foreach (preg_split('/[,;\r\n]+/', $data['numbers']) as $token) {
            if (trim($token) === '') {
                continue;
            }
            $list->add($this->businessId($request), $token, 'manual', $data['note'] ?? null, $request->user()->id) ? $added++ : $invalid++;
        }
        abort_if($added === 0, 422, 'Enter valid 10-digit Indian mobile numbers.');

        return ApiResponse::success(['added' => $added, 'invalid' => $invalid], "$added number(s) will not be called", 201);
    }

    public function removeDoNotCall(Request $request, string $business, string $entry, ObdDoNotCall $list)
    {
        $this->authorizeVoice($request, 'manage');
        $row = DB::table('obd_do_not_call')->where('business_id', $this->businessId($request))->where('id', (int) $entry)->first();
        abort_unless($row, 404);
        $list->remove($this->businessId($request), $row->phone);

        return ApiResponse::success([], 'Number removed from the do-not-call list');
    }

    public function export(Request $request)
    {
        $this->authorizeVoice($request);
        $query = $this->reportQuery($request)->orderBy('obd_recipients.id');

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            $fields = ['phone', 'name', 'campaign_name', 'attempt', 'tracking_id', 'provider_campaign_id', 'status', 'outcome', 'customer_status', 'call_time', 'customer_answer_time', 'hangup_time', 'user_input', 'bill_sec', 'total_credit', 'additional_params', 'created_at'];
            fputcsv($out, $fields, ',', '"', '');
            foreach ($query->cursor() as $row) {
                fputcsv($out, array_map(function ($field) use ($row) {
                    $value = (string) ($row->$field ?? '');

                    return preg_match('/^[=+@\-\t\r]/', $value) ? "'".$value : $value;
                }, $fields), ',', '"', '');
            }
            fclose($out);
        }, 'voice-call-reports.csv', ['Content-Type' => 'text/csv', 'Cache-Control' => 'no-store']);
    }

    public function webhook(Request $request, ObdReports $reports)
    {
        // HSPSMS forwards the report as a GET with query parameters, so the secret is part of the registered URL.
        $secret = (string) config('obd.webhook_secret');
        $given = (string) ($request->header('X-OBD-Secret') ?: $request->query('token', ''));
        abort_unless($secret !== '' && $given !== '' && hash_equals($secret, $given), 403);
        $data = $request->validate(['phone' => 'required|string|max:20', 'tracking_id' => 'required|string|max:255',
            'campaign_id' => 'required|string|max:255', 'customer_status' => 'required|string|max:100',
            'call_time' => 'nullable|string|max:64', 'customer_answer_time' => 'nullable|string|max:64',
            'hangup_time' => 'nullable|string|max:64', 'user_input' => 'nullable|string|max:64',
            'bill_sec' => 'nullable|integer|min:0|max:86400', 'total_credit' => 'nullable|numeric|min:0|max:100000000']);
        $campaign = DB::table('obd_campaigns')->where('provider_campaign_id', $data['campaign_id'])->first();
        abort_unless($campaign, 404);
        $expected = json_decode($campaign->additional_params ?? '{}', true) ?: [];
        $extra = $request->input('additional_params', []);
        if (is_string($extra)) {
            $extra = json_decode($extra, true) ?: [];
        }
        $data['additional_params'] = [];
        foreach (array_keys($expected) as $key) {
            if (in_array($key, ['token', 'api-key', 'username'], true)) {
                continue;
            }
            $value = is_array($extra) ? ($extra[$key] ?? $request->input($key)) : $request->input($key);
            if (is_scalar($value)) {
                $data['additional_params'][$key] = mb_substr((string) $value, 0, 250);
            }
        }
        ksort($data['additional_params']);
        $reports->receive($data);

        return ApiResponse::success([], 'Delivery report received');
    }
}
