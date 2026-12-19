<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\WhatsappAccount;
use App\Services\Api\ApiEndpointService;
use App\Services\WhatsApp\EvolutionAccountStatusService;
use App\Services\WhatsApp\EvolutionApiGateway;
use App\Services\WhatsApp\EvolutionMessageImporter;
use App\Services\WhatsApp\EvolutionWebhookService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class WhatsAppAccountController extends Controller
{
    public function __construct(private readonly ApiEndpointService $endpoints, private readonly EvolutionWebhookService $evolutionWebhook, private readonly EvolutionApiGateway $evolution, private readonly EvolutionMessageImporter $messageImporter, private readonly EvolutionAccountStatusService $accountStatuses) {}

    public function getBusinessesWhatsappAccounts(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $accounts = WhatsappAccount::with('branch')->where('business_id', $business->id)
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', DB::table('branches')->where('business_id', $business->id)->where('public_id', $request->input('branch_id'))->value('id')))
            ->when($request->boolean('business_level'), fn ($q) => $q->whereNull('branch_id'))
            ->latest()->get();

        foreach ($accounts as $account) {
            if ($account->provider !== 'evolution' || ! in_array($account->connection_status, ['connected', 'pending', 'qr_pending'], true)) {
                continue;
            }
            try {
                $this->accountStatuses->refresh($account);
            } catch (\Throwable $error) {
                Log::warning('Unable to refresh WhatsApp account provider status.', [
                    'account_id' => $account->public_id,
                    'message' => $error->getMessage(),
                ]);
            }
        }

        // Filter after provider refresh so newly disconnected devices disappear
        // and a completed QR session can become visible without recreating it.
        $rows = $accounts->map(fn ($account) => $account->fresh())
            ->filter(fn ($account) => $account && $account->connection_status === 'connected')
            ->map(fn ($account) => $this->safeAccount($account->loadMissing('branch')))
            ->values();

        return ApiResponse::success($rows, 'WhatsApp accounts loaded');
    }

    public function createWhatsappEmbeddedSignupSession(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $data = $request->validate(['branch_id' => ['nullable', 'string', 'max:26']]);
        $branchId = null;
        if (! empty($data['branch_id'])) {
            $branchId = DB::table('branches')->where('business_id', $business->id)->where('public_id', $data['branch_id'])->where('status', 'active')->value('id');
            abort_unless($branchId, 422, 'Selected branch is unavailable.');
        }
        $alreadyConnected = WhatsappAccount::where('business_id', $business->id)
            ->where('branch_id', $branchId)->where('connection_status', 'connected')->exists();
        abort_if($alreadyConnected, 409, $branchId ? 'This branch already has a connected WhatsApp number.' : 'This business already has a business-level WhatsApp number.');
        app(\App\Services\Billing\AccountLimits::class)->assertCanAdd((int) $business->id, 'whatsapp_numbers', 1, 'branch_id');
        $instance = 'dhanode-'.$business->public_id.'-'.Str::lower(Str::random(8));
        $provider = $this->evolution->createInstance($instance);
        $account = WhatsappAccount::create(['public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'branch_id' => $branchId, 'provider' => 'evolution', 'waba_id' => $instance, 'phone_number_id' => $instance, 'display_phone_number' => 'Pending scan', 'access_token_encrypted' => 'managed-by-server', 'connection_status' => 'pending', 'connected_by' => $request->user()->id, 'settings' => ['instance_name' => $instance]]);
        $connect = $provider;
        if (! data_get($connect, 'qrcode.code') && ! data_get($connect, 'code') && ! data_get($connect, 'qrcode.base64') && ! data_get($connect, 'base64')) {
            $connect = $this->evolution->connect($instance);
        }
        $qrCode = data_get($connect, 'qrcode.code') ?: data_get($connect, 'code');
        $qrImage = data_get($connect, 'qrcode.base64') ?: data_get($connect, 'base64');

        return ApiResponse::success(['session_token' => $account->public_id, 'account_id' => $account->public_id, 'provider' => 'evolution', 'qr_code' => $qrCode, 'qr_image' => $qrImage, 'expires_in' => 60, 'connection_status' => 'pending', 'business_id' => $business->public_id, 'branch_id' => $data['branch_id'] ?? null], 'Scan QR with WhatsApp Linked Devices', 201);
    }

    public function createWhatsappEmbeddedSignupComplete(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $data = $request->validate(['session_token' => ['required', 'string', 'max:190']]);
        $account = WhatsappAccount::where('business_id', $business->id)->where('public_id', $data['session_token'])->firstOrFail();
        $state = $this->evolution->connectionState(data_get($account->settings, 'instance_name') ?: $account->waba_id);
        $raw = strtolower((string) (data_get($state, 'instance.state') ?: data_get($state, 'state') ?: data_get($state, 'instance.status')));
        $connected = in_array($raw, ['open', 'connected'], true);
        if ($connected) {
            $instance = $this->evolution->instance(data_get($account->settings, 'instance_name') ?: $account->waba_id);
            $number = preg_replace('/\D+/', '', (string) (data_get($instance, 'number') ?: strtok((string) data_get($instance, 'ownerJid'), '@')));
            $account->update([
                'connection_status' => 'connected',
                'display_phone_number' => $number ? '+'.$number : $account->display_phone_number,
                'business_account_name' => data_get($instance, 'profileName') ?: $account->business_account_name,
                'connected_at' => $account->connected_at ?: now(),
                'disconnected_at' => null,
            ]);
        }

        return ApiResponse::success(['account' => $this->safeAccount($account->fresh()), 'connection_status' => $connected ? 'connected' : 'pending', 'provider_state' => $raw], $connected ? 'WhatsApp connected' : 'Waiting for QR scan');
    }

    public function getBusinessesWhatsappAccounts2(Request $request): Response
    {
        return ApiResponse::success($this->safeAccount($this->account($request)), 'WhatsApp account loaded');
    }

    public function syncBusinessesWhatsappAccount(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $account = WhatsappAccount::where('business_id', $business->id)
            ->where('public_id', $request->route('account'))
            ->where('provider', 'evolution')
            ->where('connection_status', 'connected')
            ->firstOrFail();
        $instance = data_get($account->settings, 'instance_name') ?: $account->waba_id;
        $page = 1;
        $result = ['received' => 0, 'imported' => 0, 'contacts' => 0];

        do {
            $batch = $this->evolution->messages($instance, $page, 100);
            $imported = $this->messageImporter->import($account, $batch['records'] ?? []);
            $result['received'] += $imported['received'];
            $result['imported'] += $imported['imported'];
            $result['contacts'] += $imported['contacts'];
            $pages = min(20, max(1, (int) ($batch['pages'] ?? 1)));
            $page++;
        } while ($page <= $pages);

        $result['account_id'] = $account->public_id;
        $result['synced_at'] = now()->toISOString();

        return ApiResponse::success($result, 'WhatsApp history synchronized');
    }

    public function createBusinessesWhatsappAccountsDisconnect(Request $request): Response
    {
        $data = $request->validate(['confirmation' => ['required', 'accepted']]);
        $account = $this->account($request);
        $this->evolution->logout(data_get($account->settings, 'instance_name') ?: $account->waba_id);
        $account->update(['connection_status' => 'disconnected', 'disconnected_at' => now()]);

        return ApiResponse::success($this->safeAccount($account->fresh()), 'WhatsApp disconnected');
    }

    public function createWebhooksWhatsapp(Request $request): Response
    {
        if ($request->route('provider') === 'meta') {
            return ApiResponse::success(app(\App\Services\WhatsApp\MetaWebhookService::class)->handle($request), 'Webhook processed', 202);
        }
        abort_unless($request->route('provider') === 'evolution', 422, 'Unsupported WhatsApp webhook provider.');

        return ApiResponse::success($this->evolutionWebhook->handle($request), 'Webhook processed', 202);
    }

    /** Meta checks its callback URL with a GET on the same address: the challenge goes back as plain text. */
    public function getWebhooksWhatsappMetaVerify(Request $request): Response
    {
        $challenge = app(\App\Services\WhatsApp\MetaWebhookService::class)->verify($request);
        abort_if($challenge === null, 403, 'Webhook verification failed.');

        return response($challenge, 200, ['Content-Type' => 'text/plain']);
    }

    public function getWebhooksWhatsappVerify(Request $request): Response
    {
        if ($request->route('provider') === 'meta') {
            return $this->getWebhooksWhatsappMetaVerify($request);
        }
        abort_unless($request->route('provider') === 'evolution', 422, 'Unsupported WhatsApp webhook provider.');

        return ApiResponse::success(['provider' => 'evolution', 'configured' => (bool) config('services.evolution.enabled')]);
    }

    private function account(Request $request): WhatsappAccount
    {
        $business = $request->attributes->get('business');

        return WhatsappAccount::where('business_id', $business->id)->where('public_id', $request->route('account'))->firstOrFail();
    }

    private function safeAccount(WhatsappAccount $account): array
    {
        return ['id' => $account->public_id, 'provider' => $account->provider, 'display_phone_number' => $account->display_phone_number, 'business_account_name' => $account->business_account_name, 'connection_status' => $account->connection_status, 'quality_rating' => $account->quality_rating, 'messaging_limit' => $account->messaging_limit, 'business_id' => $account->business?->public_id, 'branch' => $account->branch ? ['id' => $account->branch->public_id, 'name' => $account->branch->name] : null, 'connected_at' => $account->connected_at?->toISOString(), 'disconnected_at' => $account->disconnected_at?->toISOString()];
    }
}
