<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Http\Controllers\Controller;
use App\Models\WhatsappAccount;
use App\Models\WhatsappConversation;
use App\Models\WhatsappMessage;
use App\Services\Auth\WebTenantAccessService;
use App\Services\Dashboard\InboxFeed;
use App\Services\WebParity\WorkspaceReportService;
use App\Services\WhatsApp\ConversationService;
use App\Services\WhatsApp\EvolutionApiGateway;
use App\Services\WhatsApp\MetaCloudApiGateway;
use App\Support\ApiResponse;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class WhatsappController extends Controller
{
    public function __construct(private readonly EvolutionApiGateway $evolution, private readonly ConversationService $conversations, private readonly MetaCloudApiGateway $meta) {}

    // 052: WhatsApp Accounts
    public function accounts(Request $request)
    {
        $businessId = $this->businessId();
        $scope = $request->input('branch_id');
        $branchId = $scope === 'business' ? null : $this->branchId($scope);
        // Connected numbers by default. "Disconnected" shows numbers that can be reconnected; unfinished QR scans never show.
        $status = in_array($request->input('status'), ['disconnected', 'all'], true) ? $request->input('status') : 'connected';
        $accounts = DB::table('whatsapp_accounts')->leftJoin('branches', 'branches.id', '=', 'whatsapp_accounts.branch_id')
            ->where('whatsapp_accounts.business_id', $businessId)->whereNull('whatsapp_accounts.deleted_at')
            ->whereIn('whatsapp_accounts.connection_status', $status === 'all' ? ['connected', 'disconnected'] : [$status])
            ->when($request->filled('branch_id'), fn ($query) => $branchId ? $query->where('whatsapp_accounts.branch_id', $branchId) : $query->whereNull('whatsapp_accounts.branch_id'))
            ->select(['whatsapp_accounts.*', 'branches.name as branch_name', 'branches.public_id as branch_public_id'])->orderByDesc('whatsapp_accounts.is_default')->latest('whatsapp_accounts.id')->paginate(15)->withQueryString();
        $branches = DB::table('branches')->where('business_id', $businessId)->whereNull('deleted_at')->where('status', 'active')->orderBy('name')->get(['id', 'public_id', 'name']);
        // How many numbers the business has, whatever the filter shows.
        $all = DB::table('whatsapp_accounts')->where('business_id', $businessId)->whereNull('deleted_at')->whereIn('connection_status', ['connected', 'disconnected'])->get(['connection_status', 'provider']);
        $counts = ['connected' => $all->where('connection_status', 'connected')->count(), 'disconnected' => $all->where('connection_status', 'disconnected')->count(),
            'official' => $all->where('connection_status', 'connected')->where('provider', MetaCloudApiGateway::PROVIDER)->count(),
            'qr' => $all->where('connection_status', 'connected')->where('provider', 'evolution')->count()];
        $hasConnected = $counts['connected'] > 0;

        return view('admin.whatsapp.whatsapp-accounts', compact('accounts', 'branches', 'status', 'hasConnected', 'counts') + ['cloudReady' => MetaCloudApiGateway::configured()]);
    }

    // 053: Connect WhatsApp Account
    public function connect()
    {
        $branches = DB::table('branches')->where('business_id', $this->businessId())->whereNull('deleted_at')->where('status', 'active')->orderBy('name')->get(['public_id', 'name']);
        // Same check as "Connect an App": when WhatsApp is not set up on the server, say so instead of a QR button that fails.
        $ready = EvolutionApiGateway::configured();
        // With no current number yet, the new one becomes current unless the person unticks it.
        $hasDefault = DB::table('whatsapp_accounts')->where('business_id', $this->businessId())->whereNull('deleted_at')->where('connection_status', 'connected')->where('is_default', true)->exists();
        $selectedBranch = (string) request('branch_id', '');

        return view('admin.whatsapp.connect-whatsapp-account', compact('branches', 'ready', 'hasDefault', 'selectedBranch'));
    }

    public function startQrSession(Request $request)
    {
        $business = $this->activeBusiness();
        $branchId = $this->branchId($request->input('branch_id'));
        $duplicate = WhatsappAccount::where('business_id', $business->id)->where('branch_id', $branchId)->where('connection_status', 'connected')->whereNull('deleted_at')->exists();
        abort_if($duplicate, 422, $branchId ? 'This branch already has a connected WhatsApp number.' : 'This business already has a connected WhatsApp number.');
        $this->removeAbandonedScans((int) $business->id);
        app(\App\Services\Billing\AccountLimits::class)->assertCanAdd((int) $business->id, 'whatsapp_numbers', 1, 'branch_id');
        $instanceName = 'dhanode_'.$business->public_id.'_'.Str::lower(Str::random(6));

        // Customer-facing messages: plain words, no service names or settings. The details go to the error log.
        try {
            $qr = $this->evolution->createQrSession($instanceName);
        } catch (ConnectionException $e) {
            report($e);

            return ApiResponse::error('Adding a WhatsApp number is not available right now. Please try again in a few minutes.', 'WHATSAPP_PROVIDER_UNREACHABLE', 503);
        } catch (RequestException $e) {
            report($e);

            return ApiResponse::error('WhatsApp could not make a QR code right now. Please try again in a few minutes.', 'WHATSAPP_PROVIDER_REQUEST_FAILED', 502);
        } catch (RuntimeException $e) {
            $notSetUp = $e->getMessage() === 'Evolution API is not configured.';

            return ApiResponse::error(
                $notSetUp ? 'Adding a WhatsApp number is not set up yet. Please contact Dhanode support.' : $e->getMessage(),
                $notSetUp ? 'WHATSAPP_PROVIDER_NOT_CONFIGURED' : 'WHATSAPP_PROVIDER_NOT_READY',
                503
            );
        }

        $account = $this->upsertQrAccount($business, $instanceName, $branchId, [
            'display_phone_number' => 'Pending QR scan',
            'connection_status' => 'qr_pending',
            'settings' => [
                'mode' => 'qr',
                'instance_name' => $instanceName,
                'make_default' => $request->boolean('make_default'),
                'qr_started_at' => now()->toIso8601String(),
                'provider_payload' => $this->redactPayload($qr),
            ],
        ]);

        return ApiResponse::success([
            'instance_name' => $instanceName,
            'account_public_id' => $account->public_id,
            'qr_code_image' => $qr['qr_code_image'] ?? null,
            'qr_code' => $qr['qr_code'] ?? null,
            'status' => 'qr_pending',
            'expires_in' => 60,
        ], 'Scan this QR from WhatsApp to connect', 201);
    }

    public function qrSessionStatus(string $instance)
    {
        $business = $this->activeBusiness();
        $account = DB::table('whatsapp_accounts')
            ->where('business_id', $business->id)
            ->where('provider', 'evolution')
            ->where('phone_number_id', $instance)
            ->whereNull('deleted_at')
            ->first();
        abort_unless($account, 404, 'WhatsApp QR session not found');

        try {
            $statePayload = $this->evolution->connectionState($instance);
        } catch (ConnectionException $e) {
            report($e);

            return ApiResponse::error('We could not check the WhatsApp connection right now. Please try again in a few minutes.', 'WHATSAPP_PROVIDER_UNREACHABLE', 503);
        } catch (RequestException $e) {
            report($e);

            return ApiResponse::error('We could not check the WhatsApp connection right now. Please try again in a few minutes.', 'WHATSAPP_PROVIDER_REQUEST_FAILED', 502);
        } catch (RuntimeException $e) {
            $notSetUp = $e->getMessage() === 'Evolution API is not configured.';

            return ApiResponse::error(
                $notSetUp ? 'Adding a WhatsApp number is not set up yet. Please contact Dhanode support.' : $e->getMessage(),
                $notSetUp ? 'WHATSAPP_PROVIDER_NOT_CONFIGURED' : 'WHATSAPP_PROVIDER_NOT_READY',
                503
            );
        }

        $state = Str::lower((string) (
            data_get($statePayload, 'instance.state')
            ?: data_get($statePayload, 'state')
            ?: data_get($statePayload, 'connectionStatus')
            ?: data_get($statePayload, 'status')
            ?: 'unknown'
        ));

        $connected = in_array($state, ['open', 'connected', 'online'], true);
        $qr = $connected ? ['qr_code' => null, 'qr_code_image' => null] : $this->evolution->qrFromPayload($statePayload);
        if (! $connected && ! $qr['qr_code']) {
            // The state call does not carry a QR; WhatsApp rotates it every few seconds, so ask for the current one.
            $qr = rescue(fn () => $this->evolution->qrFromPayload($this->evolution->connect($instance)), $qr, false);
        }
        $settings = array_merge(json_decode($account->settings ?: '{}', true) ?: [], [
            'last_state_payload' => $this->redactPayload($statePayload),
            'last_qr_code' => $qr['qr_code'],
            'last_checked_at' => now()->toIso8601String(),
        ]);

        $values = [
            'connection_status' => $connected ? 'connected' : 'qr_pending',
            'connected_at' => $connected ? ($account->connected_at ?: now()) : $account->connected_at,
            'settings' => json_encode($settings),
            'updated_at' => now(),
        ];
        if ($connected) {
            $values += $this->connectedNumberDetails($instance);
            $values['disconnected_at'] = null;
            $hasDefault = DB::table('whatsapp_accounts')->where('business_id', $business->id)->whereNull('deleted_at')
                ->where('connection_status', 'connected')->where('is_default', true)->where('id', '!=', $account->id)->exists();
            if (! empty($settings['make_default']) || ! $hasDefault) {
                DB::table('whatsapp_accounts')->where('business_id', $business->id)->update(['is_default' => false]);
                $values['is_default'] = true;
            }
        }
        DB::table('whatsapp_accounts')->where('id', $account->id)->update($values);

        return ApiResponse::success([
            'instance_name' => $instance,
            'account_public_id' => $account->public_id,
            'status' => $connected ? 'connected' : 'qr_pending',
            'provider_state' => $state,
            'qr_code' => $qr['qr_code'],
            'qr_code_image' => $qr['qr_code_image'],
            'redirect_url' => $connected ? route('admin.whatsapp.whatsapp-accounts') : null,
        ], $connected ? 'WhatsApp connected' : 'Waiting for QR scan');
    }

    // 054: Account Health & Sync
    public function healthSync()
    {
        $base = $this->reportAccounts();

        return view('admin.live-records', ['reportTitle' => 'WhatsApp Account Health',
            'reportMetrics' => ['Accounts' => (clone $base)->count(), 'Connected' => (clone $base)->where('connection_status', 'connected')->count()],
            'reportRows' => $base->latest('id')->paginate(20),
            'reportColumns' => ['display_phone_number' => 'Number', 'connection_status' => 'Connection', 'quality_rating' => 'Provider quality', 'updated_at' => 'Last updated'],
            'reportLinks' => ['Manage accounts' => route('admin.whatsapp.whatsapp-accounts')],
            'reportNote' => 'Latest saved connection and provider quality. No synthetic latency or messaging limit is displayed.']);
    }

    // 055: WhatsApp Inbox
    public function inbox(Request $request)
    {
        $businessId = $this->businessId();
        $branchId = session('active_branch_id') ? (int) session('active_branch_id') : null;
        $userId = (int) auth()->id();
        $search = trim($request->string('search')->toString());
        $filter = $request->string('filter')->toString();
        $accountId = $this->accountId($request->input('account_id'));
        $lastMessages = DB::table('whatsapp_messages')->selectRaw('conversation_id, MAX(id) last_message_id')->groupBy('conversation_id');
        $query = DB::table('whatsapp_conversations as conversations')
            ->join('whatsapp_contacts as contacts', 'contacts.id', '=', 'conversations.whatsapp_contact_id')
            ->join('whatsapp_accounts as accounts', 'accounts.id', '=', 'conversations.whatsapp_account_id')
            ->leftJoin('branches', 'branches.id', '=', 'conversations.branch_id')
            ->leftJoin('users as assignees', 'assignees.id', '=', 'conversations.assigned_to')
            ->leftJoinSub($lastMessages, 'latest', fn ($join) => $join->on('latest.conversation_id', '=', 'conversations.id'))
            ->leftJoin('whatsapp_messages as last_message', 'last_message.id', '=', 'latest.last_message_id')
            ->where('conversations.business_id', $businessId)
            ->when($branchId, fn ($q) => $q->where(fn ($scope) => $scope->where('conversations.branch_id', $branchId)->orWhereNull('conversations.branch_id')))
            ->when($accountId, fn ($q) => $q->where('conversations.whatsapp_account_id', $accountId))
            ->when($request->filled('status'), fn ($q) => $q->where('conversations.status', $request->string('status')->toString()))
            ->when($filter === 'ai', fn ($q) => $q->where('conversations.handling_mode', 'ai'))
            ->when($filter === 'human', fn ($q) => $q->where('conversations.handling_mode', 'human'))
            ->when($search !== '', function ($q) use ($search): void {
                $like = "%{$search}%";
                $q->where(fn ($s) => $s->where('contacts.profile_name', 'like', $like)->orWhere('contacts.mobile', 'like', $like)->orWhere('contacts.wa_id', 'like', $like)->orWhere('last_message.text_body', 'like', $like));
            })
            ->select(['conversations.*', 'contacts.profile_name', 'contacts.mobile', 'contacts.wa_id', 'contacts.profile_picture_url', 'assignees.name as assigned_name', 'accounts.public_id as account_public_id', 'accounts.display_phone_number as account_number', 'branches.name as branch_name', 'last_message.text_body as last_message_text', 'last_message.message_type as last_message_type'])
            ->selectSub(fn ($q) => $q->from('whatsapp_messages as unread')->selectRaw('COUNT(*)')->whereColumn('unread.conversation_id', 'conversations.id')->where('unread.direction', 'inbound')->whereRaw("unread.created_at > COALESCE((SELECT read_at FROM whatsapp_conversation_reads WHERE conversation_id = conversations.id AND user_id = ?), '1970-01-01 00:00:00')", [$userId]), 'unread_count');
        if ($filter === 'unread') {
            $query->whereRaw("EXISTS (SELECT 1 FROM whatsapp_messages unread_filter WHERE unread_filter.conversation_id = conversations.id AND unread_filter.direction = 'inbound' AND unread_filter.created_at > COALESCE((SELECT read_at FROM whatsapp_conversation_reads WHERE conversation_id = conversations.id AND user_id = ?), '1970-01-01 00:00:00'))", [$userId]);
        }
        $conversations = $query->orderByDesc('conversations.last_message_at')->paginate(20)->withQueryString();
        $selectedConversation = $request->filled('conversation') ? $this->conversation($request->input('conversation')) : null;
        if (! $selectedConversation && $conversations->isNotEmpty()) {
            $selectedConversation = $this->conversation($conversations->first()->public_id);
        }
        $messages = $selectedConversation ? WhatsappMessage::where('conversation_id', $selectedConversation->id)->latest('id')->limit(80)->get()->reverse()->values() : collect();
        if ($selectedConversation) {
            $this->markConversationRead($selectedConversation);
        }
        $unreadCount = $this->unreadCountValue($businessId, $branchId, $userId);
        $accounts = WhatsappAccount::where('business_id', $businessId)->where('connection_status', 'connected')->whereNull('deleted_at')->orderByDesc('is_default')->orderBy('display_phone_number')->get(['id', 'public_id', 'display_phone_number', 'connection_status', 'is_default']);
        $aiSettings = DB::table('business_ai_settings')->where('business_id', $businessId)->where(fn ($q) => $q->where('branch_id', $branchId)->orWhereNull('branch_id'))->orderByRaw('branch_id IS NULL')->first();
        $trainingReady = DB::table('business_training_sessions')->where('business_id', $businessId)->where(fn ($q) => $q->where('branch_id', $branchId)->orWhereNull('branch_id'))->where('status', 'published')->exists();

        return view('admin.whatsapp.whatsapp-inbox', compact('conversations', 'selectedConversation', 'messages', 'aiSettings', 'trainingReady', 'accounts', 'unreadCount'));
    }

    public function updateAiReply(Request $request)
    {
        $businessId = (int) session('active_business_id');
        $branchId = session('active_branch_id');
        $enabled = $request->boolean('enabled');
        $trainingReady = DB::table('business_training_sessions')->where('business_id', $businessId)
            ->where(fn ($query) => $query->where('branch_id', $branchId)->orWhereNull('branch_id'))
            ->where('status', 'published')->exists();
        if ($enabled && ! $trainingReady) {
            return back()->with('error', 'Complete and publish AI Business Training before enabling AI replies.');
        }

        $settings = DB::table('business_ai_settings')->where('business_id', $businessId)
            ->where(fn ($query) => $query->where('branch_id', $branchId)->orWhereNull('branch_id'))
            ->orderByRaw('branch_id IS NULL')->first();
        if (! $settings) {
            return back()->with('error', 'Configure the AI model in AI Training before enabling AI replies.');
        }

        DB::transaction(function () use ($settings, $businessId, $branchId, $enabled) {
            DB::table('business_ai_settings')->where('id', $settings->id)->update(['auto_reply_enabled' => $enabled, 'updated_at' => now()]);
            DB::table('whatsapp_conversations')->where('business_id', $businessId)
                ->when($branchId, fn ($query) => $query->where(fn ($scope) => $scope->where('branch_id', $branchId)->orWhereNull('branch_id')))->where('status', 'open')
                ->whereNull('human_takeover_at')->update(['ai_enabled' => $enabled, 'handling_mode' => $enabled ? 'ai' : 'human', 'updated_at' => now()]);
        });

        return back()->with('success', 'AI replies '.($enabled ? 'enabled' : 'disabled').' successfully.');
    }

    /** The live chat list beside the dashboard. */
    public function conversationList(Request $request, InboxFeed $feed)
    {
        $data = $request->validate(['channel' => ['nullable', 'in:all,whatsapp,instagram,meta']]);
        $branchId = session('active_branch_id') ? (int) session('active_branch_id') : null;

        return response()->json($feed->for($this->businessId(), $branchId, (int) auth()->id(), $data['channel'] ?? 'all'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function messages(Request $request, string $conversation)
    {
        $chat = $this->conversation($conversation);
        $after = max(0, $request->integer('after_id'));
        $query = WhatsappMessage::where('conversation_id', $chat->id)->when($after, fn ($q) => $q->where('id', '>', $after));
        // The first load of a long chat needs its newest messages, not its oldest.
        $rows = $request->boolean('latest') ? $query->latest('id')->limit(60)->get()->reverse()->values() : $query->orderBy('id')->limit(100)->get();
        // The dashboard shows the newest chat by itself. Nobody has opened it yet, so it stays unread.
        if (! $request->boolean('preview')) {
            $this->markConversationRead($chat);
        }

        return response()->json(['messages' => $rows->map(fn ($message) => $this->messagePayload($chat, $message))->values(), 'unread_count' => $this->unreadCountValue($chat->business_id, session('active_branch_id'), auth()->id())]);
    }

    public function sendMessage(Request $request, string $conversation)
    {
        $chat = $this->conversation($conversation);
        if ($request->files->has('file')) {
            $data = $request->validate(['file' => ['required', 'file', 'max:204800', 'mimetypes:image/jpeg,image/png,image/webp,application/pdf,text/plain,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document'], 'caption' => ['nullable', 'string', 'max:4096'], 'reply_to_message_id' => ['nullable', 'string', 'max:26']]);
            $replyTo = filled($data['reply_to_message_id'] ?? null) ? WhatsappMessage::where('conversation_id', $chat->id)->where('public_id', $data['reply_to_message_id'])->firstOrFail() : null;
            $message = $this->conversations->sendMedia($chat, $data['file'], $data['caption'] ?? '', $request->user(), $replyTo);
        } else {
            $data = $request->validate(['text' => ['required', 'string', 'max:4096']]);
            $message = $this->conversations->sendText($chat, trim($data['text']), null, $request->user());
        }

        return response()->json(['message' => $this->messagePayload($chat, $message)], 201);
    }

    public function markRead(string $conversation)
    {
        $chat = $this->conversation($conversation);
        $this->markConversationRead($chat);

        return response()->json(['unread_count' => $this->unreadCountValue($chat->business_id, session('active_branch_id'), auth()->id())]);
    }

    public function unreadCount()
    {
        return response()->json(['unread_count' => $this->unreadCountValue($this->businessId(), session('active_branch_id'), auth()->id())]);
    }

    public function media(Request $request, string $conversation, string $message)
    {
        $chat = $this->conversation($conversation);
        $item = WhatsappMessage::where('conversation_id', $chat->id)->where('public_id', $message)->firstOrFail();
        abort_unless(in_array($item->message_type, ['image', 'sticker', 'video', 'audio', 'document'], true), 422, 'This message has no media.');
        $payload = $item->provider_payload ?: [];
        $path = data_get($payload, '_dhanode_cached_media_path');
        $disk = data_get($payload, '_dhanode_cached_media_disk', 'local');
        $mime = (string) (data_get($payload, '_dhanode_cached_media_mimetype') ?: 'application/octet-stream');
        $name = (string) (data_get($payload, '_dhanode_cached_media_filename') ?: $item->message_type.'-'.$item->public_id);
        if ($path && Storage::disk($disk)->exists($path)) {
            $binary = Storage::disk($disk)->get($path);
        } elseif ($chat->loadMissing('whatsappAccount')->whatsappAccount->provider === MetaCloudApiGateway::PROVIDER) {
            $mediaId = (string) ($item->media_id ?: data_get($payload, $item->message_type.'.id'));
            abort_unless($mediaId !== '', 404, 'WhatsApp media is no longer available.');
            try {
                [$binary, $mime] = $this->meta->downloadMedia($chat->whatsappAccount, $mediaId);
            } catch (\Throwable $e) {
                report($e);
                abort(404, 'WhatsApp media is no longer available.');
            }
        } else {
            $chat->loadMissing('whatsappAccount');
            $instance = data_get($chat->whatsappAccount->settings, 'instance_name') ?: $chat->whatsappAccount->waba_id;
            $providerPayload = data_get($payload, 'message') ? $payload : $this->evolution->message($instance, $item->provider_message_id);
            abort_unless($providerPayload, 404, 'WhatsApp media is no longer available.');
            $media = $this->evolution->mediaBase64($instance, $providerPayload);
            $encoded = (string) data_get($media, 'base64');
            if (str_contains($encoded, ',')) {
                $encoded = explode(',', $encoded, 2)[1];
            }
            $binary = base64_decode($encoded, true);
            abort_if($binary === false, 502, 'WhatsApp provider returned invalid media.');
            $mime = (string) (data_get($media, 'mimetype') ?: $mime);
        }
        // SECURITY FIX (second pass): the file type and file name of incoming WhatsApp media are chosen by
        // the SENDER (any outside person). Before this, a "document" sent with type text/html or SVG was
        // shown inline on the Dhanode site, so its script ran inside the logged-in user's session.
        // Now only known-safe picture/video/audio/PDF types open in the browser; everything else downloads.
        $baseMime = strtolower(trim(explode(';', $mime, 2)[0]));
        $inlineSafe = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'video/mp4', 'video/webm', 'video/3gpp',
            'audio/mpeg', 'audio/ogg', 'audio/mp4', 'audio/aac', 'audio/wav', 'audio/webm', 'application/pdf'];
        $safeToShow = in_array($baseMime, $inlineSafe, true);
        $disposition = ($safeToShow && ! $request->boolean('download')) ? 'inline' : 'attachment';
        $safeName = trim((string) preg_replace('/[^A-Za-z0-9._ -]/', '_', basename($name)), ' .') ?: 'whatsapp-media';
        $headers = [
            'Content-Type' => $safeToShow ? (string) preg_replace('/[^A-Za-z0-9\/+.;=_ -]/', '', $mime) : 'application/octet-stream',
            'Content-Disposition' => $disposition.'; filename="'.$safeName.'"',
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ];
        if ($baseMime !== 'application/pdf') {
            // Nothing inside a media response may run scripts or load anything else.
            $headers['Content-Security-Policy'] = "default-src 'none'; style-src 'unsafe-inline'; sandbox";
        }

        return response($binary, 200, $headers);
    }

    public function takeover(Request $request, string $conversation)
    {
        $chat = $this->conversation($conversation);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:2000']]);
        DB::transaction(function () use ($chat, $data): void {
            $chat->update(['handling_mode' => 'human', 'ai_enabled' => false, 'human_takeover_at' => now()]);
            DB::table('whatsapp_human_takeovers')->updateOrInsert(['conversation_id' => $chat->id, 'ended_at' => null], ['business_id' => $chat->business_id, 'requested_by_type' => 'human', 'requested_by_user_id' => auth()->id(), 'assigned_to' => auth()->id(), 'reason' => $data['reason'] ?? 'Manual takeover from web inbox', 'started_at' => now(), 'updated_at' => now(), 'created_at' => now()]);
        });

        return response()->json(['handling_mode' => 'human']);
    }

    public function releaseToAi(string $conversation)
    {
        $chat = $this->conversation($conversation);
        $ready = DB::table('business_training_sessions')->where('business_id', $chat->business_id)->where(fn ($q) => $q->where('branch_id', $chat->branch_id)->orWhereNull('branch_id'))->where('status', 'published')->exists();
        $enabled = DB::table('business_ai_settings')->where('business_id', $chat->business_id)
            ->where(fn ($q) => $q->where('branch_id', $chat->branch_id)->orWhereNull('branch_id'))
            ->orderByRaw('branch_id IS NULL')->value('auto_reply_enabled');
        abort_unless($ready && $enabled, 422, 'Publish AI Training and enable AI auto-reply for this scope first.');
        DB::transaction(function () use ($chat): void {
            $chat->update(['handling_mode' => 'ai', 'human_takeover_at' => null, 'ai_enabled' => true]);
            DB::table('whatsapp_human_takeovers')->where('conversation_id', $chat->id)->whereNull('ended_at')->update(['ended_at' => now(), 'resolution' => 'Released to AI from web inbox', 'updated_at' => now()]);
        });

        return response()->json(['handling_mode' => 'ai']);
    }

    public function disconnect(Request $request, string $account)
    {
        $data = $request->validate(['confirmation' => ['required', 'accepted']]);
        $item = WhatsappAccount::where('business_id', $this->businessId())->where('public_id', $account)->whereNull('deleted_at')->firstOrFail();
        if ($item->provider === 'evolution') {
            try {
                $this->evolution->logout(data_get($item->settings, 'instance_name') ?: $item->waba_id);
            } catch (\Throwable $error) {
                report($error);
            }
        }
        // An official (Meta) number keeps its token so it can be reconnected; it just stops receiving and sending here.
        $item->update(['connection_status' => 'disconnected', 'disconnected_at' => now(), 'is_default' => false]);

        return back()->with('success', 'WhatsApp disconnected. Existing contacts, conversations and messages were preserved.');
    }

    // 056: Conversation Details
    public function conversationDetails($id)
    {
        // SECURITY FIX: this page loaded ANY business's chat by its number in the URL.
        // The helper below only finds a conversation of the active business (and branch).
        // The inbox already shows the whole chat, with replies, assignment and the AI switch.
        return redirect()->route('admin.whatsapp.whatsapp-inbox', ['conversation' => $this->conversation($id)->public_id]);
    }

    // 057: Message Composer. Bulk WhatsApp has the form that really sends a message to a number.
    public function composer()
    {
        return redirect()->route('admin.whatsapp.msgking', ['tab' => 'send']);
    }

    // 058: Media & Attachments
    public function mediaAttachments()
    {
        return app(WorkspaceReportService::class)->show('media');
    }

    // 059: Template List
    public function templates()
    {
        $base = DB::table('whatsapp_templates')->where('business_id', $this->businessId())
            ->whereIn('whatsapp_account_id', $this->reportAccounts()->select('id'));

        return view('admin.live-records', ['reportTitle' => 'WhatsApp Templates',
            'reportMetrics' => ['Total templates' => (clone $base)->count(), 'Approved' => (clone $base)->whereRaw('LOWER(status) = ?', ['approved'])->count(), 'Pending review' => (clone $base)->whereRaw('LOWER(status) = ?', ['pending'])->count(), 'Rejected' => (clone $base)->whereRaw('LOWER(status) = ?', ['rejected'])->count()],
            'reportRows' => $base->latest('id')->paginate(20), 'reportColumns' => ['name' => 'Template', 'category' => 'Category', 'language_code' => 'Language', 'status' => 'Provider status', 'last_synced_at' => 'Last synced'],
            'reportLinks' => ['Bulk WhatsApp' => route('admin.whatsapp.msgking')],
            'reportNote' => 'Templates cannot be created here yet. The status shown is the last one saved in Dhanode; it is not checked with Meta when you open the page.']);
    }

    // 060: Create / Edit Template. Nothing sends a template to Meta yet; the list explains that.
    public function createTemplate()
    {
        return redirect()->route('admin.whatsapp.template-list');
    }

    // 061: Template Approval Status
    public function templateApprovalStatus()
    {
        $templates = DB::table('whatsapp_templates')->where('business_id', $this->businessId())->whereIn('whatsapp_account_id', $this->reportAccounts()->select('id'))
            ->select('id', 'name', 'category', 'language_code', 'status', 'rejection_reason', 'last_synced_at')->latest('id')->paginate(20);
        $templates->through(function ($template) {
            $template->rejection_reason = $template->rejection_reason ?: 'None';

            return $template;
        });

        return view('admin.live-records', ['reportTitle' => 'Template Approval', 'reportSubtitle' => 'What Meta decided about your WhatsApp templates.', 'reportRows' => $templates,
            'reportColumns' => ['name' => 'Template', 'category' => 'Category', 'language_code' => 'Language', 'status' => 'Meta status', 'rejection_reason' => 'Reason for rejection', 'last_synced_at' => 'Last updated'],
            'reportNote' => 'This is the last status saved in Dhanode. It is not checked with Meta when you open the page.']);
    }

    // 062: Human Takeover & Assignment
    public function humanTakeover()
    {
        $base = DB::table('whatsapp_human_takeovers as t')->join('whatsapp_conversations as c', 'c.id', '=', 't.conversation_id')
            ->leftJoin('users as u', 'u.id', '=', 't.assigned_to')->where('t.business_id', $this->businessId())
            ->whereIn('c.whatsapp_account_id', $this->reportAccounts()->select('id'));

        return view('admin.live-records', ['reportTitle' => 'Human Takeover & Agent Handoff',
            'reportMetrics' => ['Active handoffs' => (clone $base)->whereNull('t.ended_at')->count(), 'Completed handoffs' => (clone $base)->whereNotNull('t.ended_at')->count()],
            'reportRows' => $base->select('t.*', 'u.name as agent')->orderByDesc('t.id')->paginate(20),
            'reportColumns' => ['reason' => 'Reason', 'agent' => 'Assigned agent', 'started_at' => 'Started', 'ended_at' => 'Ended', 'resolution' => 'Resolution'],
            'reportLinks' => ['Manage in inbox' => route('admin.whatsapp.whatsapp-inbox')]]);
    }

    // 063: Webhook Event Monitor
    public function webhookMonitor()
    {
        $base = DB::table('whatsapp_webhook_events')->whereIn('phone_number_id', $this->reportAccounts()->whereNotNull('phone_number_id')->select('phone_number_id'));

        return view('admin.live-records', ['reportTitle' => 'WhatsApp Webhook Event Monitor',
            'reportMetrics' => ['Received today' => (clone $base)->whereDate('created_at', today())->count(), 'Failed events' => (clone $base)->where('processing_status', 'failed')->count(), 'Processed events' => (clone $base)->where('processing_status', 'processed')->count()],
            'reportRows' => $base->latest('id')->paginate(20),
            'reportColumns' => ['created_at' => 'Received', 'event_type' => 'Event type', 'phone_number_id' => 'Phone ID', 'processing_status' => 'Status', 'attempts' => 'Attempts', 'processed_at' => 'Processed'],
            'reportNote' => 'Raw payloads and credentials are deliberately excluded. Refresh to read the latest saved events.']);
    }

    private function reportAccounts()
    {
        $context = app(WebTenantAccessService::class)->authorize(auth()->user(), 'whatsapp.view');
        $assigned = DB::table('branch_user')->where('business_user_id', $context->membership_id)->pluck('branch_id');

        return DB::table('whatsapp_accounts')->where('business_id', $this->businessId())->whereNull('deleted_at')
            ->where('connection_status', 'connected')
            ->when(! $context->is_owner && $assigned->isNotEmpty(), fn ($q) => $q->whereIn('branch_id', $assigned))
            ->when(session('active_branch_id'), fn ($q) => $q->where('branch_id', session('active_branch_id')));
    }

    // 064: WhatsApp Automation Rules
    public function automationRules()
    {
        return app(\App\Services\WebParity\ConnectionRecordsService::class)->automationRules($this->businessId());
    }

    /**
     * Official WhatsApp Business API: Embedded Signup finished in the browser. The code becomes a business token,
     * the number is read from Meta, the WABA's webhooks are pointed at Dhanode and the number is registered.
     */
    public function completeCloudSignup(Request $request)
    {
        abort_unless(MetaCloudApiGateway::configured(), 503, 'The official WhatsApp Business API is not set up yet. Please contact Dhanode support.');
        $data = $request->validate([
            'code' => ['required', 'string', 'max:2000'], 'waba_id' => ['required', 'string', 'max:64', 'regex:/^\d+$/'],
            'phone_number_id' => ['required', 'string', 'max:64', 'regex:/^\d+$/'], 'branch_id' => ['nullable', 'string', 'max:26'], 'make_default' => ['nullable', 'boolean'],
        ]);
        $business = $this->activeBusiness();
        // Dhanode checks the business's documents first (Official WhatsApp page); only then may it connect.
        abort_unless(\App\Models\WhatsappKycRequest::approvedFor((int) $business->id), 403, 'Official WhatsApp is unlocked after Dhanode approves your KYC documents.');
        $branchId = $this->branchId($data['branch_id'] ?? null);
        $taken = WhatsappAccount::where('provider', MetaCloudApiGateway::PROVIDER)->where('phone_number_id', $data['phone_number_id'])
            ->where('business_id', '!=', $business->id)->whereNull('deleted_at')->exists();
        abort_if($taken, 422, 'This WhatsApp number is already linked to another business on Dhanode.');
        $existing = WhatsappAccount::where('provider', MetaCloudApiGateway::PROVIDER)->where('phone_number_id', $data['phone_number_id'])->where('business_id', $business->id)->first();
        if (! $existing || $existing->connection_status !== 'connected') {
            app(\App\Services\Billing\AccountLimits::class)->assertCanAdd((int) $business->id, 'whatsapp_numbers', 1, 'branch_id');
        }

        try {
            $token = $this->meta->exchangeCode($data['code']);
            $phone = $this->meta->phoneNumber($data['phone_number_id'], $token);
            $waba = rescue(fn () => $this->meta->businessAccount($data['waba_id'], $token), [], false);
            rescue(fn () => $this->meta->subscribeApp($data['waba_id'], $token), null, true);
            $pin = (string) (rescue(fn () => decrypt((string) data_get($existing?->settings, 'pin_encrypted')), null, false) ?: random_int(100000, 999999));
            // A number that already runs on the Cloud API (platform_type) counts as registered even when our PIN is refused.
            $registered = (bool) rescue(fn () => $this->meta->registerPhone($data['phone_number_id'], $token, $pin), false, false)
                || strtoupper((string) data_get($phone, 'platform_type')) === 'CLOUD_API';
        } catch (ConnectionException $e) {
            report($e);

            return ApiResponse::error('Meta could not be reached right now. Please try again in a few minutes.', 'WHATSAPP_META_UNREACHABLE', 503);
        } catch (RuntimeException $e) {
            report($e);

            return ApiResponse::error($e->getMessage(), 'WHATSAPP_META_SIGNUP_FAILED', 422);
        }
        $ownerBusinessId = (string) data_get($waba, 'owner_business_info.id');
        $verification = $ownerBusinessId !== '' ? $this->meta->businessVerificationStatus($ownerBusinessId, $token) : null;

        $settings = array_merge($existing?->settings ?: [], [
            'mode' => 'cloud_api', 'pin_encrypted' => encrypt($pin), 'registered' => (bool) $registered,
            'waba_name' => data_get($waba, 'name'), 'account_review_status' => strtolower((string) data_get($waba, 'account_review_status')) ?: null,
            'owner_business_id' => $ownerBusinessId ?: null, 'business_verification_status' => $verification,
            'name_status' => strtolower((string) data_get($phone, 'name_status')) ?: null, 'code_verification_status' => strtolower((string) data_get($phone, 'code_verification_status')) ?: null,
            'status_checked_at' => now()->toIso8601String(),
        ]);
        $hasDefault = WhatsappAccount::where('business_id', $business->id)->whereNull('deleted_at')->where('connection_status', 'connected')
            ->where('is_default', true)->when($existing, fn ($q) => $q->where('id', '!=', $existing->id))->exists();
        $makeDefault = $request->boolean('make_default') || ! $hasDefault;
        $values = [
            'business_id' => $business->id, 'branch_id' => $branchId, 'provider' => MetaCloudApiGateway::PROVIDER,
            'waba_id' => $data['waba_id'], 'phone_number_id' => $data['phone_number_id'],
            'display_phone_number' => $this->formatDisplayNumber((string) data_get($phone, 'display_phone_number')),
            'business_account_name' => (string) (data_get($phone, 'verified_name') ?: data_get($waba, 'name') ?: $business->name),
            'access_token_encrypted' => encrypt($token), 'token_expires_at' => null,
            'quality_rating' => data_get($phone, 'quality_rating') ? strtoupper((string) data_get($phone, 'quality_rating')) : null,
            'messaging_limit' => data_get($phone, 'messaging_limit_tier') ? (string) data_get($phone, 'messaging_limit_tier') : null,
            'connection_status' => 'connected', 'connected_by' => $request->user()->id,
            'connected_at' => $existing?->connected_at ?: now(), 'disconnected_at' => null, 'settings' => $settings, 'is_default' => $makeDefault,
        ];
        $account = DB::transaction(function () use ($existing, $values, $business, $makeDefault) {
            if ($makeDefault) {
                WhatsappAccount::where('business_id', $business->id)->update(['is_default' => false]);
            }
            if ($existing) {
                $existing->update($values);

                return $existing->fresh();
            }

            return WhatsappAccount::create(['public_id' => (string) Str::ulid()] + $values);
        });

        return ApiResponse::success([
            'account_public_id' => $account->public_id, 'display_phone_number' => $account->display_phone_number,
            'business_verification_status' => $verification, 'registered' => (bool) $registered,
            'redirect_url' => route('admin.whatsapp.official'),
        ], 'WhatsApp Business API connected', 201);
    }

    /** Re-reads quality, messaging limit, account review and business verification from Meta. */
    public function refreshCloudStatus(string $account)
    {
        $item = WhatsappAccount::where('business_id', $this->businessId())->where('public_id', $account)->where('provider', MetaCloudApiGateway::PROVIDER)->whereNull('deleted_at')->firstOrFail();
        try {
            $token = $this->meta->tokenFor($item);
            $phone = $this->meta->phoneNumber($item->phone_number_id, $token);
            $waba = rescue(fn () => $this->meta->businessAccount($item->waba_id, $token), [], false);
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Meta could not be asked for the status of this number right now. Please try again in a few minutes.');
        }
        $settings = $item->settings ?: [];
        if (! ($settings['registered'] ?? true)) {
            $pin = (string) (rescue(fn () => decrypt((string) ($settings['pin_encrypted'] ?? '')), null, false) ?: random_int(100000, 999999));
            $settings['pin_encrypted'] = encrypt($pin);
            $settings['registered'] = (bool) rescue(fn () => $this->meta->registerPhone($item->phone_number_id, $token, $pin), false, false)
                || strtoupper((string) data_get($phone, 'platform_type')) === 'CLOUD_API';
        }
        $ownerBusinessId = (string) (data_get($waba, 'owner_business_info.id') ?: ($settings['owner_business_id'] ?? ''));
        $settings = array_merge($settings, [
            'waba_name' => data_get($waba, 'name', $settings['waba_name'] ?? null),
            'account_review_status' => strtolower((string) data_get($waba, 'account_review_status')) ?: ($settings['account_review_status'] ?? null),
            'owner_business_id' => $ownerBusinessId ?: null,
            'business_verification_status' => $ownerBusinessId !== '' ? $this->meta->businessVerificationStatus($ownerBusinessId, $token) : ($settings['business_verification_status'] ?? null),
            'name_status' => strtolower((string) data_get($phone, 'name_status')) ?: null, 'status_checked_at' => now()->toIso8601String(),
        ]);
        $item->update([
            'display_phone_number' => $this->formatDisplayNumber((string) data_get($phone, 'display_phone_number')) ?: $item->display_phone_number,
            'business_account_name' => (string) (data_get($phone, 'verified_name') ?: $item->business_account_name),
            'quality_rating' => data_get($phone, 'quality_rating') ? strtoupper((string) data_get($phone, 'quality_rating')) : $item->quality_rating,
            'messaging_limit' => data_get($phone, 'messaging_limit_tier') ? (string) data_get($phone, 'messaging_limit_tier') : $item->messaging_limit,
            'settings' => $settings,
        ]);

        return back()->with('success', 'Status of '.$item->display_phone_number.' refreshed from Meta.');
    }

    private function formatDisplayNumber(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', $raw);

        return $digits !== '' ? '+'.$digits : trim($raw);
    }

    /** The real phone number and profile name of a linked instance; nothing when the gateway cannot say. */
    private function connectedNumberDetails(string $instance): array
    {
        $details = rescue(fn () => $this->evolution->instance($instance), [], false);
        $number = preg_replace('/\D+/', '', (string) (data_get($details, 'number') ?: strtok((string) data_get($details, 'ownerJid'), '@')));
        $values = [];
        if ($number) {
            $values['display_phone_number'] = '+'.$number;
        }
        if (filled(data_get($details, 'profileName'))) {
            $values['business_account_name'] = (string) data_get($details, 'profileName');
        }

        return $values;
    }

    /** Makes one connected number the business's current number. */
    public function setDefault(string $account)
    {
        $businessId = $this->businessId();
        $item = WhatsappAccount::where('business_id', $businessId)->where('public_id', $account)->whereNull('deleted_at')->firstOrFail();
        abort_unless($item->connection_status === 'connected', 422, 'Connect this number first, then make it the current number.');
        DB::transaction(function () use ($businessId, $item): void {
            WhatsappAccount::where('business_id', $businessId)->where('id', '!=', $item->id)->update(['is_default' => false]);
            $item->update(['is_default' => true]);
        });

        return back()->with('success', $item->display_phone_number.' is now the current WhatsApp number.');
    }

    private function businessId(): int
    {
        $id = (int) session('active_business_id');
        abort_unless($id, 422, 'Select a business before opening WhatsApp.');

        return $id;
    }

    private function branchId(mixed $publicId): ?int
    {
        if (! filled($publicId)) {
            return session('active_branch_id') ? (int) session('active_branch_id') : null;
        }
        $id = DB::table('branches')->where('business_id', $this->businessId())->where(fn ($q) => $q->where('public_id', $publicId)->orWhere('id', is_numeric($publicId) ? (int) $publicId : 0))->whereNull('deleted_at')->where('status', 'active')->value('id');
        abort_unless($id, 422, 'Selected branch is unavailable.');

        return (int) $id;
    }

    private function accountId(mixed $publicId): ?int
    {
        if (! filled($publicId)) {
            return null;
        }
        $id = WhatsappAccount::where('business_id', $this->businessId())->where('public_id', $publicId)->whereNull('deleted_at')->value('id');
        abort_unless($id, 422, 'Selected WhatsApp account is unavailable.');

        return (int) $id;
    }

    private function conversation(int|string $id): WhatsappConversation
    {
        return WhatsappConversation::with(['whatsappContact', 'whatsappAccount', 'assignedTo'])->where('business_id', $this->businessId())
            ->when(session('active_branch_id'), fn ($q, $branch) => $q->where(fn ($scope) => $scope->where('branch_id', $branch)->orWhereNull('branch_id')))
            ->where(fn ($q) => $q->where('public_id', $id)->orWhere('id', is_numeric($id) ? (int) $id : 0))->firstOrFail();
    }

    private function markConversationRead(WhatsappConversation $chat): void
    {
        DB::table('whatsapp_conversation_reads')->updateOrInsert(['conversation_id' => $chat->id, 'user_id' => auth()->id()], ['business_id' => $chat->business_id, 'read_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
    }

    private function unreadCountValue(int $businessId, mixed $branchId, int $userId): int
    {
        return DB::table('whatsapp_messages as messages')->join('whatsapp_conversations as conversations', 'conversations.id', '=', 'messages.conversation_id')->leftJoin('whatsapp_conversation_reads as reads', function ($join) use ($userId) {
            $join->on('reads.conversation_id', '=', 'conversations.id')->where('reads.user_id', $userId);
        })->where('conversations.business_id', $businessId)->when($branchId, fn ($q) => $q->where(fn ($scope) => $scope->where('conversations.branch_id', $branchId)->orWhereNull('conversations.branch_id')))->where('messages.direction', 'inbound')->whereRaw("messages.created_at > COALESCE(reads.read_at, '1970-01-01 00:00:00')")->count();
    }

    private function messagePayload(WhatsappConversation $chat, WhatsappMessage $message): array
    {
        $hasMedia = in_array($message->message_type, ['image', 'sticker', 'video', 'audio', 'document'], true);

        return ['id' => $message->id, 'public_id' => $message->public_id, 'direction' => $message->direction, 'sender_type' => $message->sender_type, 'message_type' => $message->message_type, 'text_body' => $message->text_body, 'status' => $message->status, 'reply_to_message_id' => $message->reply_to_message_id, 'media_url' => $hasMedia ? route('admin.whatsapp.media', [$chat->public_id, $message->public_id]) : null, 'download_url' => $hasMedia ? route('admin.whatsapp.media', [$chat->public_id, $message->public_id]).'?download=1' : null, 'created_at' => optional($message->created_at)->toIso8601String()];
    }

    private function activeBusiness(): object
    {
        $business = DB::table('businesses')
            ->where('id', $this->businessId())
            ->whereNull('deleted_at')
            ->first();

        abort_unless($business, 404, 'Active business not found');

        return $business;
    }

    /**
     * QR scans this business started and never finished. Each one left a "Pending scan" row; after 30 minutes
     * without a check the code has long expired, so the row is put away (kept for history, shown nowhere).
     */
    private function removeAbandonedScans(int $businessId): void
    {
        DB::table('whatsapp_accounts')->where('business_id', $businessId)->where('provider', 'evolution')
            ->whereIn('connection_status', ['pending', 'qr_pending'])->whereNull('connected_at')->whereNull('deleted_at')
            ->where('updated_at', '<', now()->subMinutes(30))->update(['deleted_at' => now(), 'updated_at' => now()]);
    }

    private function upsertQrAccount(object $business, string $instanceName, ?int $branchId, array $values): object
    {
        $userId = request()->user()?->id ?: $business->owner_user_id;
        abort_unless($userId, 422, 'A user is required to connect WhatsApp');

        $payload = [
            'business_id' => $business->id,
            'branch_id' => $branchId,
            'provider' => 'evolution',
            'waba_id' => $instanceName,
            'phone_number_id' => $instanceName,
            'display_phone_number' => $values['display_phone_number'],
            'business_account_name' => $business->name,
            'access_token_encrypted' => encrypt(config('services.evolution.api_key') ?: 'pending'),
            'connection_status' => $values['connection_status'],
            'connected_by' => $userId,
            'settings' => json_encode($values['settings']),
            'updated_at' => now(),
        ];

        $existing = DB::table('whatsapp_accounts')
            ->where('provider', 'evolution')
            ->where('phone_number_id', $instanceName)
            ->first();

        if ($existing) {
            DB::table('whatsapp_accounts')->where('id', $existing->id)->update($payload);

            return DB::table('whatsapp_accounts')->where('id', $existing->id)->first();
        }

        $id = DB::table('whatsapp_accounts')->insertGetId(array_merge($payload, [
            'public_id' => (string) Str::ulid(),
            'created_at' => now(),
        ]));

        return DB::table('whatsapp_accounts')->where('id', $id)->first();
    }

    private function redactPayload(array $payload): array
    {
        return collect($payload)
            ->reject(fn ($value, string $key): bool => preg_match('/token|secret|apikey|api_key/i', $key) === 1)
            ->all();
    }
}
