<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Jobs\LaunchMsgKingBulkCampaign;
use App\Models\MsgKingBulkCampaign;
use App\Models\MsgKingBulkRecipient;
use App\Models\MsgKingIntegration;
use App\Services\Auth\RbacService;
use App\Services\WhatsApp\MsgKingApiGateway;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class MsgKingController extends Controller
{
    public function __construct(private readonly MsgKingApiGateway $gateway, private readonly RbacService $rbac) {}

    public function overview(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $integration = MsgKingIntegration::where('business_id', $business->id)->first();
        $allowed = $this->gateway->allowedWabas($business->id);
        $requestedWaba = trim((string) $request->query('waba_id'));
        if ($requestedWaba !== '' && ! in_array($requestedWaba, $allowed, true)) {
            return ApiResponse::error('This WhatsApp business account is not assigned to this business.', 'WABA_ACCESS_DENIED', 403);
        }
        $selectedWaba = $requestedWaba !== '' ? $requestedWaba : ($allowed[0] ?? '');
        $wabas = [];
        $providerCampaigns = [];
        $error = null;
        $configured = $this->gateway->configured($business->id);
        $sendConfigured = $this->gateway->configured($business->id, true);
        if ($configured) {
            try {
                $wabas = $this->records($this->gateway->wabas($business->id), ['wabas', 'accounts']);
                if ($allowed !== []) {
                    $wabas = array_values(array_filter($wabas, fn ($item) => in_array($this->wabaId($item), $allowed, true)));
                    $providerCampaigns = $this->records($this->gateway->campaigns($business->id, $selectedWaba, 100), ['campaigns', 'reports']);
                }
            } catch (Throwable $exception) {
                $error = $exception->getMessage();
            }
        }
        $local = MsgKingBulkCampaign::where('business_id', $business->id)->latest('id')->limit(50)->get()->map(fn ($campaign) => $this->campaignPayload($campaign));

        return ApiResponse::success([
            'configured' => $configured,
            'can_manage' => $this->canManage($request) && $sendConfigured,
            'credential_status' => [
                'managed_by_environment' => true,
                'read_key_saved' => $configured,
                'reply_key_saved' => $sendConfigured,
                'webhook_secret_saved' => $allowed !== [] && (filled(config('services.msgking.business_public_id'))
                    ? filled(config('services.msgking.webhook_secret')) : filled($integration?->webhookSecret())),
                'last_verified_at' => $integration?->last_verified_at?->toISOString(),
                'last_error' => $integration?->last_error,
            ],
            'allowed_waba_ids' => $allowed,
            'selected_waba_id' => $selectedWaba,
            'wabas' => $wabas,
            'provider_campaigns' => $providerCampaigns,
            'local_campaigns' => $local,
            'stats' => [
                'campaigns' => MsgKingBulkCampaign::where('business_id', $business->id)->count(),
                'recipients' => (int) MsgKingBulkCampaign::where('business_id', $business->id)->sum('total_recipients'),
                'sent' => (int) MsgKingBulkCampaign::where('business_id', $business->id)->sum('sent_count'),
                'delivered' => (int) MsgKingBulkCampaign::where('business_id', $business->id)->sum('delivered_count'),
                'read' => (int) MsgKingBulkCampaign::where('business_id', $business->id)->sum('read_count'),
                'failed' => (int) MsgKingBulkCampaign::where('business_id', $business->id)->sum('failed_count'),
            ],
            'webhook_events' => DB::table('msgking_webhook_events')->where('business_id', $business->id)->latest('received_at')->limit(50)->get(),
            'provider_error' => $error,
            'webhook_url' => route('api.v1.msgking.webhook'),
        ], 'WhatsApp Broadcast loaded');
    }

    public function chats(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $data = $request->validate(['waba_id' => ['required', 'string', Rule::in($this->gateway->allowedWabas($business->id))], 'offset' => ['nullable', 'integer', 'min:0']]);

        return ApiResponse::success($this->records($this->gateway->chats($business->id, $data['waba_id'], 50, (int) ($data['offset'] ?? 0)), ['chats', 'conversations']), 'WhatsApp chats loaded');
    }

    public function messages(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $data = $request->validate(['waba_id' => ['required', 'string', Rule::in($this->gateway->allowedWabas($business->id))], 'phone_number' => ['required', 'string', 'max:20']]);
        $phone = $this->normalizePhone($data['phone_number']);
        abort_if($phone === '', 422, 'Enter a valid mobile number.');

        return ApiResponse::success($this->records($this->gateway->messages($business->id, $data['waba_id'], $phone, 100), ['messages']), 'WhatsApp messages loaded');
    }

    public function send(Request $request): Response
    {
        $this->authorizeManage($request);
        $business = $request->attributes->get('business');
        if (! $this->gateway->configured($business->id, true)) {
            return ApiResponse::error('Sending broadcasts is not switched on for your account yet. Please contact support.', 'MSGKING_NOT_CONFIGURED', 422);
        }
        $data = $request->validate(['waba_id' => ['required', 'string', Rule::in($this->gateway->allowedWabas($business->id))], 'to' => ['required', 'string', 'max:20'], 'message' => ['required', 'string', 'max:4096'], 'session_confirmed' => ['accepted']]);
        $phone = $this->normalizePhone($data['to']);
        abort_if($phone === '', 422, 'Enter a valid mobile number.');
        $key = (string) Str::uuid();
        $response = $this->gateway->sendMessage($business->id, $data['waba_id'], $phone, trim($data['message']), $key);
        $campaign = $this->auditDirect($request, $phone, $data, $key, $response);

        return ApiResponse::success($this->campaignPayload($campaign), 'Message sent on WhatsApp', 201);
    }

    public function bulk(Request $request): Response
    {
        $this->authorizeManage($request);
        $business = $request->attributes->get('business');
        if (! $this->gateway->configured($business->id, true)) {
            return ApiResponse::error('Sending broadcasts is not switched on for your account yet. Please contact support.', 'MSGKING_NOT_CONFIGURED', 422);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'waba_id' => ['required', 'string', Rule::in($this->gateway->allowedWabas($business->id))],
            'message' => ['required', 'string', 'max:4096'],
            'recipients' => ['nullable', 'string', 'max:100000'],
            'recipients_file' => ['nullable', 'file', 'mimes:csv,txt', 'max:2048'],
            'scheduled_at' => ['nullable', 'date', 'after_or_equal:now'],
            'consent_confirmed' => ['accepted'],
            'session_confirmed' => ['accepted'],
        ]);
        $numbers = $this->recipientNumbers($request);
        abort_if($numbers === [], 422, 'Add at least one valid mobile number.');
        abort_if(count($numbers) > 5000, 422, 'A single run supports up to 5,000 unique recipients.');
        $campaign = DB::transaction(function () use ($business, $request, $data, $numbers): MsgKingBulkCampaign {
            $campaign = MsgKingBulkCampaign::create(['public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'created_by' => $request->user()->id, 'waba_id' => $data['waba_id'], 'name' => trim($data['name']), 'message_body' => trim($data['message']), 'status' => 'scheduled', 'total_recipients' => count($numbers), 'scheduled_at' => $data['scheduled_at'] ?? now()]);
            foreach ($numbers as $number) {
                MsgKingBulkRecipient::create(['campaign_id' => $campaign->id, 'phone_number' => $number, 'idempotency_key' => hash('sha256', $campaign->public_id.'|'.$number)]);
            }

            return $campaign;
        });
        LaunchMsgKingBulkCampaign::dispatch($campaign->id)->afterCommit();

        return ApiResponse::success($this->campaignPayload($campaign), 'Bulk WhatsApp campaign queued', 202);
    }

    public function campaign(Request $request, string $business, string $campaign): Response
    {
        $business = $request->attributes->get('business');
        $item = MsgKingBulkCampaign::where('business_id', $business->id)->where('public_id', $campaign)->firstOrFail();

        return ApiResponse::success(['campaign' => $this->campaignPayload($item), 'recipients' => $item->recipients()->latest('id')->limit(500)->get()->map(fn ($row) => [
            'phone_number' => $row->phone_number, 'status' => $row->status, 'delivery_status' => $row->delivery_status,
            'attempts' => $row->attempts, 'provider_message_id' => $row->provider_message_id, 'sent_at' => $row->sent_at?->toISOString(),
            'delivered_at' => $row->delivered_at?->toISOString(), 'read_at' => $row->read_at?->toISOString(), 'error' => $row->error,
        ])], 'Broadcast report loaded');
    }

    public function export(Request $request, string $business, string $campaign): Response
    {
        $business = $request->attributes->get('business');
        $item = MsgKingBulkCampaign::where('business_id', $business->id)
            ->where('public_id', $campaign)
            ->firstOrFail();

        return response()->streamDownload(function () use ($item): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Phone', 'Status', 'Delivery', 'Attempts', 'Message ID', 'Sent at', 'Delivered at', 'Read at', 'Error']);
            $item->recipients()->orderBy('id')->each(fn ($row) => fputcsv($out, \App\Support\CsvSafe::row([
                $row->phone_number,
                $row->status,
                $row->delivery_status,
                $row->attempts,
                $row->provider_message_id,
                $row->sent_at,
                $row->delivered_at,
                $row->read_at,
                $row->error,
            ])));
            fclose($out);
        }, Str::slug($item->name).'-report.csv', ['Content-Type' => 'text/csv']);
    }

    public function settings(Request $request): Response
    {
        abort(404, 'WhatsApp Broadcast is set up by Dhanode support.');
        $this->authorizeManage($request);
        $business = $request->attributes->get('business');
        $data = $request->validate(['read_api_key' => ['nullable', 'string', 'min:8', 'max:1000'], 'reply_api_key' => ['nullable', 'string', 'min:8', 'max:1000'], 'webhook_secret' => ['nullable', 'string', 'min:16', 'max:1000'], 'allowed_waba_ids' => ['nullable', 'array', 'max:100'], 'allowed_waba_ids.*' => ['string', 'max:120']]);
        $integration = MsgKingIntegration::firstOrNew(['business_id' => $business->id]);
        foreach (['read_api_key' => 'read_api_key_encrypted', 'reply_api_key' => 'reply_api_key_encrypted', 'webhook_secret' => 'webhook_secret_encrypted'] as $input => $field) {
            if (filled($data[$input] ?? null)) {
                $integration->{$field} = encrypt(trim($data[$input]));
            }
        }
        $integration->fill(['allowed_waba_ids' => array_values(array_unique($data['allowed_waba_ids'] ?? $integration->allowed_waba_ids ?? [])), 'status' => 'active', 'updated_by' => $request->user()->id])->save();
        try {
            $available = collect($this->records($this->gateway->wabas($business->id), ['wabas', 'accounts']))->map(fn ($item) => $this->wabaId($item))->filter()->values()->all();
            abort_if(array_diff($integration->allowed_waba_ids ?: [], $available) !== [], 422, 'A selected WABA is not available to this API key.');
            $integration->update(['last_verified_at' => now(), 'last_error' => null]);
        } catch (Throwable $exception) {
            $integration->update(['last_error' => Str::limit($exception->getMessage(), 2000, '')]);
            throw $exception;
        }

        return $this->overview($request);
    }

    private function auditDirect(Request $request, string $phone, array $data, string $key, array $provider): MsgKingBulkCampaign
    {
        $business = $request->attributes->get('business');

        return DB::transaction(function () use ($business, $request, $phone, $data, $key, $provider): MsgKingBulkCampaign {
            $campaign = MsgKingBulkCampaign::create(['public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'created_by' => $request->user()->id, 'waba_id' => $data['waba_id'], 'name' => 'Direct message to +'.$phone, 'message_body' => trim($data['message']), 'status' => 'completed', 'total_recipients' => 1, 'queued_count' => 1, 'sent_count' => 1, 'scheduled_at' => now(), 'started_at' => now(), 'completed_at' => now()]);
            MsgKingBulkRecipient::create(['campaign_id' => $campaign->id, 'phone_number' => $phone, 'status' => 'sent', 'idempotency_key' => $key, 'provider_message_id' => (string) (data_get($provider, 'message_id') ?: data_get($provider, 'data.message_id') ?: data_get($provider, 'id') ?: ''), 'attempts' => 1, 'sent_at' => now(), 'provider_response' => $provider]);

            return $campaign;
        });
    }

    private function campaignPayload(MsgKingBulkCampaign $campaign): array
    {
        return ['id' => $campaign->public_id, 'name' => $campaign->name, 'waba_id' => $campaign->waba_id, 'status' => $campaign->status, 'total_recipients' => $campaign->total_recipients, 'queued_count' => $campaign->queued_count, 'sent_count' => $campaign->sent_count, 'delivered_count' => $campaign->delivered_count, 'read_count' => $campaign->read_count, 'failed_count' => $campaign->failed_count, 'scheduled_at' => $campaign->scheduled_at?->toISOString(), 'started_at' => $campaign->started_at?->toISOString(), 'completed_at' => $campaign->completed_at?->toISOString(), 'last_error' => $campaign->last_error];
    }

    private function recipientNumbers(Request $request): array
    {
        $values = preg_split('/[\s,;]+/', (string) $request->input('recipients'), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if ($request->hasFile('recipients_file')) {
            $handle = fopen($request->file('recipients_file')->getRealPath(), 'r');
            while ($handle && ($row = fgetcsv($handle)) !== false) {
                $values[] = $row[0] ?? '';
            }
            if ($handle) {
                fclose($handle);
            }
        }

        return array_values(array_unique(array_filter(array_map(fn ($value) => $this->normalizePhone((string) $value), $values))));
    }

    private function normalizePhone(string $value): string
    {
        $digits = preg_replace('/\D+/', '', $value) ?: '';
        $digits = strlen($digits) === 10 ? '91'.$digits : $digits;

        return strlen($digits) >= 11 && strlen($digits) <= 15 ? $digits : '';
    }

    private function records(array $payload, array $keys): array
    {
        foreach ($keys as $key) {
            $value = data_get($payload, $key) ?? data_get($payload, 'data.'.$key);
            if (is_array($value)) {
                return array_values($value);
            }
        }
        $data = data_get($payload, 'data');

        return is_array($data) && array_is_list($data) ? $data : (array_is_list($payload) ? $payload : []);
    }

    private function wabaId(array $item): string
    {
        return (string) ($item['waba_id'] ?? $item['id'] ?? $item['business_account_id'] ?? '');
    }

    private function canManage(Request $request): bool
    {
        return $this->rbac->allows((array) $request->attributes->get('business_permissions', []), 'whatsapp.manage');
    }

    private function authorizeManage(Request $request): void
    {
        abort_unless($this->canManage($request), 403, 'Your assigned role does not allow this action.');
    }
}
