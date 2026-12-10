<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Jobs\SendObdBatch;
use App\Services\Auth\RbacService;
use App\Services\Voice\ObdAudio;
use App\Services\Voice\ObdGateway;
use App\Services\Voice\ObdReports;
use App\Support\ApiResponse;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class VoiceCallingController extends Controller
{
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
        $query = DB::table($table)->where('business_id', $request->attributes->get('business')->id);
        $branch = $request->attributes->get('branch');
        if ($branch) {
            $query->where('branch_id', $branch->id);
        }
        if (! $this->admin($request)) {
            $query->where('created_by', $request->user()->id);
            $branches = $this->assignedBranches($request);
            if ($branches) {
                $query->whereIn('branch_id', $branches);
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

    public function overview(Request $request)
    {
        $this->authorizeVoice($request);
        $calls = DB::table('obd_recipients')->whereIn('campaign_id', $this->scope($request, 'obd_campaigns')->select('id'));

        return ApiResponse::success([
            'configured' => $this->gateway->ready(), 'setup' => $this->gateway->readiness(),
            'can_manage' => $this->can($request, 'manage'), 'can_approve' => $this->can($request, 'approve'),
            'timezone' => 'Asia/Kolkata', 'max_audio_seconds' => 30, 'provider_batch_limit' => 500,
            'approval_note' => 'Template approval is an internal workspace review. HSPSMS template-approval API is not provided in the supplied documentation.',
            'report_note' => 'Call outcomes and charges are updated from provider delivery reports; accepted does not mean answered.',
            'stats' => [
                'templates' => $this->scope($request, 'obd_templates')->count(),
                'campaigns' => $this->scope($request, 'obd_campaigns')->count(), 'recipients' => (clone $calls)->count(),
                'reported' => (clone $calls)->whereNotNull('dlr_received_at')->count(),
                'answered' => (clone $calls)->whereNotNull('customer_answer_time')->count(),
                'awaiting_report' => (clone $calls)->where('status', 'accepted')->count(),
                'needs_review' => (clone $calls)->where('status', 'unknown')->count(),
                'bill_seconds' => (clone $calls)->sum('bill_sec'), 'provider_credits' => (clone $calls)->sum('total_credit'),
            ],
            'status_breakdown' => (clone $calls)->selectRaw('status, count(*) as total')->groupBy('status')->get(),
            'dtmf_breakdown' => (clone $calls)->whereNotNull('user_input')->where('user_input', '!=', '')
                ->selectRaw('user_input, count(*) as total')->groupBy('user_input')->get(),
        ], 'Voice calling workspace loaded');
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
                'audio_path' => $path, 'duration_seconds' => $duration, 'status' => 'pending_review',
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

    public function campaigns(Request $request)
    {
        $this->authorizeVoice($request);

        return ApiResponse::success($this->scope($request, 'obd_campaigns')->latest('id')->paginate(20)->toArray());
    }

    public function create(Request $request)
    {
        $this->authorizeVoice($request, 'manage');
        $data = $request->validate(['name' => 'required|string|max:120', 'template_id' => 'required|string|size:26',
            'submenu_template_id' => 'nullable|string|size:26', 'is_dtmf' => 'required|boolean',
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
        $data['additional_params'] = empty($data['additional_params']) ? null : json_encode($data['additional_params']);
        $publicId = (string) Str::ulid();
        DB::table('obd_campaigns')->insert($identity + $data + ['public_id' => $publicId, 'status' => 'draft', 'created_at' => now(), 'updated_at' => now()]);

        return ApiResponse::success(['public_id' => $publicId], 'Campaign draft saved', 201);
    }

    private function campaign(Request $request, string $id): object
    {
        $row = $this->scope($request, 'obd_campaigns')->where('public_id', $id)->first();
        abort_unless($row, 404, 'Campaign not found.');

        return $row;
    }

    public function register(Request $request, string $business, string $campaign)
    {
        $this->authorizeVoice($request, 'manage');
        abort_unless($this->gateway->ready(), 422, 'Voice calling setup is incomplete. Contact your administrator.');
        $row = $this->campaign($request, $campaign);
        if ($row->status === 'ready') {
            return ApiResponse::success((array) $row);
        }
        abort_if($row->end_date < now('Asia/Kolkata')->toDateString(), 422, 'This campaign has expired.');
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

        return ApiResponse::success((array) $this->campaign($request, $campaign), 'Campaign registered; no calls sent yet');
    }

    public function push(Request $request, string $business, string $campaign)
    {
        $this->authorizeVoice($request, 'manage');
        $data = $request->validate(['numbers' => 'required|string|max:160000', 'request_key' => 'required|uuid', 'consent_confirmed' => 'accepted']);
        $row = $this->campaign($request, $campaign);
        abort_unless($this->gateway->ready() && $row->status === 'ready', 422, 'Register the campaign and complete setup before calling.');
        abort_if($row->end_date < now('Asia/Kolkata')->toDateString(), 422, 'This campaign has expired.');
        $tokens = preg_split('/[,;\r\n]+/', trim($data['numbers']));
        $numbers = [];
        foreach ($tokens as $token) {
            if (trim($token) === '') {
                continue;
            }
            $number = ObdReports::phone($token);
            abort_unless($number, 422, 'Enter valid 10-digit Indian mobile numbers, optionally prefixed with +91.');
            $numbers[$number] = $number;
        }
        abort_unless(count($numbers) > 0 && count($numbers) <= 10000, 422, 'Enter between 1 and 10,000 unique mobile numbers.');
        $batch = DB::transaction(function () use ($row, $data, $numbers, $request) {
            DB::table('obd_campaigns')->where('id', $row->id)->lockForUpdate()->first();
            $existing = DB::table('obd_batches')->where('campaign_id', $row->id)->where('request_key', $data['request_key'])->first();
            if ($existing) {
                return $existing;
            }
            $id = DB::table('obd_batches')->insertGetId(['public_id' => (string) Str::ulid(), 'campaign_id' => $row->id,
                'request_key' => $data['request_key'], 'recipient_count' => count($numbers), 'created_by' => $request->user()->id,
                'consent_confirmed_at' => now(), 'status' => 'queued', 'created_at' => now(), 'updated_at' => now()]);
            foreach (array_chunk(array_values($numbers), 500) as $chunk) {
                DB::table('obd_recipients')->insert(array_map(fn ($phone) => ['batch_id' => $id, 'campaign_id' => $row->id,
                    'phone' => $phone, 'status' => 'queued', 'created_at' => now(), 'updated_at' => now()], $chunk));
            }
            SendObdBatch::dispatch($id)->afterCommit();

            return DB::table('obd_batches')->find($id);
        });

        return ApiResponse::success((array) $batch, 'Calls queued in batches of up to 500', 202);
    }

    public function batches(Request $request, string $business, string $campaign)
    {
        $this->authorizeVoice($request);
        $row = $this->campaign($request, $campaign);

        return ApiResponse::success(DB::table('obd_batches')->where('campaign_id', $row->id)->latest('id')->paginate(20)->toArray());
    }

    public function cancel(Request $request, string $business, string $campaign, string $batch)
    {
        $this->authorizeVoice($request, 'manage');
        $row = $this->campaign($request, $campaign);
        DB::transaction(function () use ($row, $batch) {
            $item = DB::table('obd_batches')->where('campaign_id', $row->id)->where('public_id', $batch)->lockForUpdate()->first();
            abort_unless($item, 404);
            abort_unless($item->status === 'queued', 409, 'Only unsent queued batches can be cancelled.');
            DB::table('obd_batches')->where('id', $item->id)->update(['status' => 'cancelled', 'updated_at' => now()]);
            DB::table('obd_recipients')->where('batch_id', $item->id)->where('status', 'queued')->update(['status' => 'cancelled', 'updated_at' => now()]);
        });

        return ApiResponse::success([], 'Queued calls cancelled');
    }

    private function reportQuery(Request $request): Builder
    {
        $data = $request->validate(['campaign' => 'nullable|string|size:26', 'status' => 'nullable|string|max:40',
            'phone' => 'nullable|string|max:15', 'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d|after_or_equal:from',
            'dtmf' => 'nullable|string|max:64']);
        $campaigns = $this->scope($request, 'obd_campaigns');
        if (! empty($data['campaign'])) {
            $campaigns->where('public_id', $data['campaign']);
        }

        return DB::table('obd_recipients')->whereIn('campaign_id', $campaigns->select('id'))
            ->select('obd_recipients.*')
            ->selectSub(DB::table('obd_campaigns')->select('provider_campaign_id')->whereColumn('id', 'obd_recipients.campaign_id'), 'provider_campaign_id')
            ->when(! empty($data['status']), fn ($q) => $q->where('status', $data['status']))
            ->when(! empty($data['phone']), fn ($q) => $q->where('phone', 'like', '%'.$data['phone'].'%'))
            ->when(isset($data['dtmf']) && $data['dtmf'] !== '', fn ($q) => $q->where('user_input', $data['dtmf']))
            ->when(! empty($data['from']), fn ($q) => $q->whereDate('created_at', '>=', $data['from']))
            ->when(! empty($data['to']), fn ($q) => $q->whereDate('created_at', '<=', $data['to']));
    }

    public function reports(Request $request)
    {
        $this->authorizeVoice($request);

        return ApiResponse::success($this->reportQuery($request)->latest('id')->paginate(20)->toArray());
    }

    public function export(Request $request)
    {
        $this->authorizeVoice($request);
        $query = $this->reportQuery($request)->orderBy('id');

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            $fields = ['phone', 'tracking_id', 'provider_campaign_id', 'status', 'customer_status', 'call_time', 'customer_answer_time', 'hangup_time', 'user_input', 'bill_sec', 'total_credit', 'additional_params', 'created_at'];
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
        $secret = (string) config('obd.webhook_secret');
        abort_unless($secret !== '' && hash_equals($secret, (string) ($request->header('X-OBD-Secret') ?: $request->query('token'))), 403);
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
