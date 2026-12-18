<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Http\Controllers\Controller;
use App\Jobs\LaunchMsgKingBulkCampaign;
use App\Models\MsgKingBulkCampaign;
use App\Models\MsgKingBulkRecipient;
use App\Models\MsgKingIntegration;
use App\Services\Auth\RbacService;
use App\Services\WhatsApp\MsgKingApiGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class MsgKingController extends Controller
{
    public function index(Request $request, MsgKingApiGateway $gateway)
    {
        $businessId = $this->businessId();
        $integration = MsgKingIntegration::where('business_id', $businessId)->first();
        $configured = $gateway->configured($businessId);
        if (! $configured) {
            // Not set up for this business yet: one clear page instead of an error on every tab.
            return view('admin.whatsapp.msgking-setup');
        }
        $canManage = $this->canManage($request);
        $tab = in_array($request->query('tab'), ['overview', 'inbox', 'send', 'reports'], true)
            ? $request->query('tab') : 'overview';
        $wabas = [];
        $remoteCampaigns = [];
        $chats = [];
        $messages = [];
        $providerError = null;

        if ($configured) {
            try {
                $wabas = $this->records($gateway->wabas($businessId), ['wabas', 'accounts']);
            } catch (Throwable $exception) {
                $providerError = $exception->getMessage();
            }
        }
        $allowed = $gateway->allowedWabas($businessId);
        $wabas = array_values(array_filter($wabas, fn ($waba) => in_array($this->wabaId($waba), $allowed, true)));
        $selectedWaba = (string) ($request->query('waba_id') ?: ($allowed[0] ?? ''));
        abort_if($selectedWaba !== '' && ! in_array($selectedWaba, $allowed, true), 403);
        if ($configured && $selectedWaba !== '') {
            try {
                if (in_array($tab, ['overview', 'reports'], true)) {
                    $remoteCampaigns = $this->records($gateway->campaigns($businessId, $selectedWaba, 100), ['campaigns', 'reports']);
                }
                if ($tab === 'inbox') {
                    $chats = $this->records($gateway->chats($businessId, $selectedWaba, 50, max(0, $request->integer('offset'))), ['chats', 'conversations']);
                    $phone = $this->normalizePhone((string) $request->query('phone'));
                    if ($phone !== '') {
                        $messages = $this->records($gateway->messages($businessId, $selectedWaba, $phone, 100), ['messages']);
                    }
                }
            } catch (Throwable $exception) {
                $providerError = $exception->getMessage();
            }
        }

        $sendConfigured = $gateway->configured($businessId, true);
        $localCampaigns = MsgKingBulkCampaign::where('business_id', $businessId)->latest('id')->paginate(15)->withQueryString();
        $stats = [
            'campaigns' => MsgKingBulkCampaign::where('business_id', $businessId)->count(),
            'recipients' => MsgKingBulkCampaign::where('business_id', $businessId)->sum('total_recipients'),
            'sent' => MsgKingBulkCampaign::where('business_id', $businessId)->sum('sent_count'),
            'failed' => MsgKingBulkCampaign::where('business_id', $businessId)->sum('failed_count'),
        ];
        $webhookEvents = DB::table('msgking_webhook_events')->where('business_id', $businessId)->latest('received_at')->limit(50)->get();

        return view('admin.whatsapp.msgking-hub', compact(
            'integration', 'configured', 'sendConfigured', 'canManage', 'tab', 'wabas', 'selectedWaba', 'remoteCampaigns',
            'chats', 'messages', 'providerError', 'localCampaigns', 'stats', 'webhookEvents'
        ));
    }

    public function settings(Request $request, MsgKingApiGateway $gateway)
    {
        abort(404);
        abort_unless($this->canManage($request), 403, 'WhatsApp manage permission is required.');
        $businessId = $this->businessId();
        $data = $request->validate([
            'read_api_key' => ['nullable', 'string', 'min:8', 'max:1000'],
            'reply_api_key' => ['nullable', 'string', 'min:8', 'max:1000'],
            'webhook_secret' => ['nullable', 'string', 'min:16', 'max:1000'],
            'allowed_waba_ids' => ['nullable', 'array', 'max:100'],
            'allowed_waba_ids.*' => ['string', 'max:120'],
        ]);
        $integration = MsgKingIntegration::firstOrNew(['business_id' => $businessId]);
        if (filled($data['read_api_key'] ?? null)) {
            $integration->read_api_key_encrypted = encrypt(trim($data['read_api_key']));
        }
        if (filled($data['reply_api_key'] ?? null)) {
            $integration->reply_api_key_encrypted = encrypt(trim($data['reply_api_key']));
        }
        if (filled($data['webhook_secret'] ?? null)) {
            $integration->webhook_secret_encrypted = encrypt(trim($data['webhook_secret']));
        }
        $integration->status = 'active';
        $integration->updated_by = $request->user()->id;
        $integration->allowed_waba_ids = array_values(array_unique($data['allowed_waba_ids'] ?? $integration->allowed_waba_ids ?? []));
        $integration->save();

        try {
            $available = collect($this->records($gateway->wabas($businessId), ['wabas', 'accounts']))->map(fn ($item) => $this->wabaId($item))->filter()->values()->all();
            $invalid = array_diff($integration->allowed_waba_ids ?: [], $available);
            if ($invalid !== []) {
                throw new RuntimeException('One or more selected WABAs are not available to this API key.');
            }
            $integration->update(['last_verified_at' => now(), 'last_error' => null]);
        } catch (Throwable $exception) {
            $integration->update(['last_error' => Str::limit($exception->getMessage(), 2000, '')]);

            return back()->withInput()->with('error', 'Settings saved, but verification failed: '.$exception->getMessage());
        }

        return redirect()->route('admin.whatsapp.msgking', ['tab' => 'settings'])->with('success', 'MsgKing connection verified and saved securely.');
    }

    public function send(Request $request, MsgKingApiGateway $gateway)
    {
        abort_unless($this->canManage($request), 403, 'WhatsApp manage permission is required.');
        $businessId = $this->businessId();
        $allowed = $gateway->allowedWabas($businessId);
        $data = $request->validate([
            'waba_id' => ['required', 'string', Rule::in($allowed)],
            'to' => ['required', 'string', 'max:20'],
            'message' => ['required', 'string', 'max:4096'],
            'session_confirmed' => ['accepted'],
        ]);
        $phone = $this->normalizePhone($data['to']);
        if ($phone === '') {
            return back()->withErrors(['to' => 'Enter a valid 10 to 15 digit mobile number.'])->withInput();
        }
        $idempotencyKey = (string) Str::uuid();
        try {
            $providerResponse = $gateway->sendMessage($businessId, $data['waba_id'], $phone, trim($data['message']), $idempotencyKey);
        } catch (Throwable $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }
        DB::transaction(function () use ($businessId, $request, $data, $phone, $idempotencyKey, $providerResponse): void {
            $campaign = MsgKingBulkCampaign::create([
                'public_id' => (string) Str::ulid(),
                'business_id' => $businessId,
                'created_by' => $request->user()->id,
                'waba_id' => $data['waba_id'],
                'name' => 'Direct message to +'.$phone,
                'message_body' => trim($data['message']),
                'status' => 'completed',
                'total_recipients' => 1,
                'queued_count' => 1,
                'sent_count' => 1,
                'scheduled_at' => now(),
                'started_at' => now(),
                'completed_at' => now(),
            ]);
            MsgKingBulkRecipient::create([
                'campaign_id' => $campaign->id,
                'phone_number' => $phone,
                'status' => 'sent',
                'idempotency_key' => $idempotencyKey,
                'provider_message_id' => (string) (data_get($providerResponse, 'message_id') ?: data_get($providerResponse, 'data.message_id') ?: data_get($providerResponse, 'id') ?: ''),
                'attempts' => 1,
                'sent_at' => now(),
                'provider_response' => $providerResponse,
            ]);
        });

        return redirect()->route('admin.whatsapp.msgking', ['tab' => 'send', 'waba_id' => $data['waba_id']])->with('success', 'Message sent on WhatsApp.');
    }

    public function bulk(Request $request, MsgKingApiGateway $gateway)
    {
        abort_unless($this->canManage($request), 403, 'WhatsApp manage permission is required.');
        $businessId = $this->businessId();
        if (! $gateway->configured($businessId, true)) {
            return back()->withErrors(['waba_id' => 'Sending broadcasts is not switched on for your account yet. Please contact support.']);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'waba_id' => ['required', 'string', Rule::in($gateway->allowedWabas($businessId))],
            'message' => ['required', 'string', 'max:4096'],
            'recipients' => ['nullable', 'string', 'max:100000'],
            'recipients_file' => ['nullable', 'file', 'mimes:csv,txt', 'max:2048'],
            'scheduled_at' => ['nullable', 'date', 'after_or_equal:now'],
            'consent_confirmed' => ['accepted'],
            'session_confirmed' => ['accepted'],
        ]);
        $numbers = $this->recipientNumbers($request);
        if ($numbers === []) {
            return back()->withErrors(['recipients' => 'Add at least one valid 10 to 15 digit mobile number.'])->withInput();
        }
        if (count($numbers) > 5000) {
            return back()->withErrors(['recipients' => 'A single run supports up to 5,000 unique recipients.'])->withInput();
        }

        $campaign = DB::transaction(function () use ($data, $numbers, $businessId, $request): MsgKingBulkCampaign {
            $campaign = MsgKingBulkCampaign::create([
                'public_id' => (string) Str::ulid(),
                'business_id' => $businessId,
                'created_by' => $request->user()->id,
                'waba_id' => $data['waba_id'],
                'name' => trim($data['name']),
                'message_body' => trim($data['message']),
                'status' => 'scheduled',
                'total_recipients' => count($numbers),
                'scheduled_at' => $data['scheduled_at'] ?? now(),
            ]);
            foreach ($numbers as $number) {
                MsgKingBulkRecipient::create([
                    'campaign_id' => $campaign->id,
                    'phone_number' => $number,
                    'idempotency_key' => hash('sha256', $campaign->public_id.'|'.$number),
                ]);
            }

            return $campaign;
        });
        LaunchMsgKingBulkCampaign::dispatch($campaign->id)->afterCommit();

        return redirect()->route('admin.whatsapp.msgking.campaign', $campaign->public_id)->with('success', 'Broadcast queued for '.number_format(count($numbers)).' customers.');
    }

    public function campaign(string $campaign)
    {
        $item = MsgKingBulkCampaign::where('business_id', $this->businessId())->where('public_id', $campaign)->firstOrFail();
        $recipients = $item->recipients()->latest('id')->paginate(100);

        return view('admin.whatsapp.msgking-campaign', compact('item', 'recipients'));
    }

    public function export(string $campaign)
    {
        $item = MsgKingBulkCampaign::where('business_id', $this->businessId())->where('public_id', $campaign)->firstOrFail();

        return response()->streamDownload(function () use ($item): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Phone', 'Status', 'Delivery', 'Attempts', 'Message ID', 'Sent at', 'Delivered at', 'Read at', 'Error']);
            $item->recipients()->orderBy('id')->each(fn ($row) => fputcsv($out, \App\Support\CsvSafe::row([
                $row->phone_number, $row->status, $row->delivery_status, $row->attempts, $row->provider_message_id,
                $row->sent_at, $row->delivered_at, $row->read_at, $row->error,
            ])));
            fclose($out);
        }, Str::slug($item->name).'-report.csv', ['Content-Type' => 'text/csv']);
    }

    private function recipientNumbers(Request $request): array
    {
        $values = preg_split('/[\s,;]+/', (string) $request->input('recipients'), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if ($request->hasFile('recipients_file')) {
            $handle = fopen($request->file('recipients_file')->getRealPath(), 'r');
            while ($handle && ($row = fgetcsv($handle)) !== false) {
                if (isset($row[0])) {
                    $values[] = $row[0];
                }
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
        if (strlen($digits) === 10) {
            $digits = '91'.$digits;
        }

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

    private function wabaId(array $waba): string
    {
        return (string) ($waba['waba_id'] ?? $waba['id'] ?? $waba['business_account_id'] ?? '');
    }

    private function businessId(): int
    {
        $id = (int) session('active_business_id');
        abort_unless($id, 422, 'Select a business first.');

        return $id;
    }

    private function canManage(Request $request): bool
    {
        $permissions = (array) view()->shared('webPermissionCodes', []);

        return (bool) view()->shared('webIsBusinessOwner', false)
            || app(RbacService::class)->allows($permissions, 'whatsapp.manage');
    }
}
