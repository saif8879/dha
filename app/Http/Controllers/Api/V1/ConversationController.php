<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AiGeneration;
use App\Models\BusinessAiSetting;
use App\Models\BusinessTrainingSession;
use App\Models\WhatsappConversation;
use App\Models\WhatsappMessage;
use App\Services\WhatsApp\ConversationService;
use App\Services\WhatsApp\EvolutionApiGateway;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class ConversationController extends Controller
{
    public function __construct(private ConversationService $conversations, private EvolutionApiGateway $evolution) {}

    public function getBusinessesConversations(Request $request): Response
    {
        $b = $request->attributes->get('business');
        $userId = $request->user()->id;
        $filter = $request->string('filter')->toString();
        $branchId = $request->filled('branch_id')
            ? DB::table('branches')->where('business_id', $b->id)->where('public_id', $request->input('branch_id'))->value('id')
            : null;
        abort_if($request->filled('branch_id') && ! $branchId, 422, 'Selected branch is unavailable.');
        $accountId = $request->filled('account_id')
            ? DB::table('whatsapp_accounts')->where('business_id', $b->id)->where('public_id', $request->input('account_id'))->value('id')
            : null;
        abort_if($request->filled('account_id') && ! $accountId, 422, 'Selected WhatsApp account is unavailable.');
        $rows = WhatsappConversation::with(['whatsappContact', 'assignedTo', 'lastMessage', 'branch', 'whatsappAccount'])
            ->where('business_id', $b->id)
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $branchId))
            ->when($request->boolean('business_level'), fn ($q) => $q->whereNull('branch_id'))
            ->when($request->filled('account_id'), fn ($q) => $q->where('whatsapp_account_id', $accountId))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($filter === 'ai', fn ($q) => $q->where('handling_mode', 'ai'))
            ->when($filter === 'human', fn ($q) => $q->where('handling_mode', 'human'))
            ->withCount(['messages as unread_count' => function ($q) use ($userId) {
                $q->where('direction', 'inbound')->whereRaw('whatsapp_messages.created_at > COALESCE((SELECT read_at FROM whatsapp_conversation_reads WHERE conversation_id = whatsapp_conversations.id AND user_id = ?), ?)', [$userId, '1970-01-01 00:00:00']);
            }])
            ->when($filter === 'unread', fn ($q) => $q->whereHas('messages', function ($messages) use ($userId) {
                $messages->where('direction', 'inbound')->whereRaw('whatsapp_messages.created_at > COALESCE((SELECT read_at FROM whatsapp_conversation_reads WHERE conversation_id = whatsapp_conversations.id AND user_id = ?), ?)', [$userId, '1970-01-01 00:00:00']);
            }))
            ->orderByDesc('last_message_at')->paginate(min(100, max(1, $request->integer('limit', 20))));

        return ApiResponse::success(collect($rows->items())->map(fn ($c) => $this->serializeConversation($c))->values(), 'Conversations loaded', 200, ['pagination' => ['current_page' => $rows->currentPage(), 'total' => $rows->total(), 'last_page' => $rows->lastPage()], 'unread_count' => (int) collect($rows->items())->sum('unread_count')]);
    }

    public function unreadCount(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $branchId = $request->filled('branch_id')
            ? DB::table('branches')->where('business_id', $business->id)->where('public_id', $request->input('branch_id'))->value('id')
            : null;
        abort_if($request->filled('branch_id') && ! $branchId, 422, 'Selected branch is unavailable.');

        $count = DB::table('whatsapp_messages as messages')
            ->join('whatsapp_conversations as conversations', 'conversations.id', '=', 'messages.conversation_id')
            ->leftJoin('whatsapp_conversation_reads as reads', function ($join) use ($request) {
                $join->on('reads.conversation_id', '=', 'conversations.id')
                    ->where('reads.user_id', '=', $request->user()->id);
            })
            ->where('conversations.business_id', $business->id)
            ->when($branchId, fn ($query) => $query->where('conversations.branch_id', $branchId))
            ->where('messages.direction', 'inbound')
            ->whereRaw("messages.created_at > COALESCE(reads.read_at, '1970-01-01 00:00:00')")
            ->count();

        return ApiResponse::success(['unread_count' => $count], 'Inbox unread count loaded');
    }

    public function getBusinessesConversations2(Request $request): Response
    {
        $conversation = $this->conversation($request)->load(['whatsappContact', 'assignedTo', 'lastMessage', 'branch', 'whatsappAccount']);

        return ApiResponse::success($this->serializeConversation($conversation));
    }

    public function getBusinessesConversationsMessages(Request $request): Response
    {
        $c = $this->conversation($request);
        $rows = $c->messages()->orderByDesc('id')->paginate(min(100, max(1, $request->integer('limit', 30))));
        DB::table('whatsapp_conversation_reads')->updateOrInsert(
            ['conversation_id' => $c->id, 'user_id' => $request->user()->id],
            ['business_id' => $c->business_id, 'read_at' => now(), 'created_at' => now(), 'updated_at' => now()]
        );

        return ApiResponse::success($rows->items(), 'Messages loaded', 200, ['pagination' => ['current_page' => $rows->currentPage(), 'total' => $rows->total()]]);
    }

    public function markRead(Request $request): Response
    {
        $c = $this->conversation($request);
        DB::table('whatsapp_conversation_reads')->updateOrInsert(
            ['conversation_id' => $c->id, 'user_id' => $request->user()->id],
            ['business_id' => $c->business_id, 'read_at' => now(), 'created_at' => now(), 'updated_at' => now()]
        );

        return ApiResponse::success(['conversation_id' => $c->public_id, 'unread_count' => 0, 'read_at' => now()->toISOString()], 'Conversation marked read');
    }

    public function media(Request $request): Response
    {
        $conversation = $this->conversation($request)->load('whatsappAccount');
        $message = WhatsappMessage::where('conversation_id', $conversation->id)
            ->where('public_id', $request->route('message'))->firstOrFail();
        abort_unless(in_array($message->message_type, ['image', 'video', 'audio', 'sticker', 'document'], true), 422, 'This message has no downloadable media.');
        $payload = $message->provider_payload;
        $cachedPath = data_get($payload, '_dhanode_cached_media_path');
        $cachedDisk = data_get($payload, '_dhanode_cached_media_disk', 'local');
        if ($cachedPath && Storage::disk($cachedDisk)->exists($cachedPath)) {
            return ApiResponse::success([
                'base64' => base64_encode(Storage::disk($cachedDisk)->get($cachedPath)),
                'mimetype' => data_get($payload, '_dhanode_cached_media_mimetype'),
            ]);
        }
        $instance = data_get($conversation->whatsappAccount->settings, 'instance_name')
            ?: $conversation->whatsappAccount->waba_id;
        abort_unless($instance, 422, 'WhatsApp instance is unavailable.');
        if (! data_get($payload, 'message')) {
            $payload = $this->evolution->message($instance, $message->provider_message_id);
        }
        abort_unless($payload, 404, 'WhatsApp media is no longer available.');
        $media = $this->evolution->mediaBase64($instance, $payload);

        return ApiResponse::success(['base64' => data_get($media, 'base64'), 'mimetype' => data_get($media, 'mimetype')]);
    }

    public function createBusinessesConversationsMessages(Request $request): Response
    {
        $conversation = $this->conversation($request);
        if ($request->files->has('file')) {
            $data = $request->validate([
                'file' => ['required', 'file', 'max:204800', 'mimetypes:image/jpeg,image/png,image/webp,video/mp4,video/webm,audio/mpeg,audio/ogg,application/pdf,text/plain,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
                'caption' => ['nullable', 'string', 'max:4096'],
                'reply_to_message_id' => ['nullable', 'string', 'max:26'],
            ]);
            $replyTo = filled($data['reply_to_message_id'] ?? null)
                ? WhatsappMessage::where('conversation_id', $conversation->id)->where('public_id', $data['reply_to_message_id'])->firstOrFail()
                : null;

            return ApiResponse::success($this->conversations->sendMedia(
                $conversation, $data['file'], $data['caption'] ?? '', $request->user(), $replyTo
            ), 'Attachment sent', 201);
        }
        $data = $request->validate(['text' => ['required', 'string', 'max:4096']]);

        return ApiResponse::success($this->conversations->sendText($conversation, $data['text'], null, $request->user()), 'Message sent', 201);
    }

    public function createBusinessesConversationsAiSuggestion(Request $request): Response
    {
        return ApiResponse::success($this->conversations->generate($this->conversation($request), $request->user()), 'AI suggestion generated', 201);
    }

    public function createConversationsAiSuggestionSend(Request $request): Response
    {
        $c = $this->conversation($request);
        $g = AiGeneration::where('public_id', $request->route('generation'))->where('conversation_id', $c->id)->firstOrFail();

        return ApiResponse::success($this->conversations->sendGeneration($c, $g), 'AI message sent', 201);
    }

    public function createBusinessesConversationsTakeover(Request $request): Response
    {
        $c = $this->conversation($request);
        $c->update(['handling_mode' => 'human', 'ai_enabled' => false, 'human_takeover_at' => now()]);

        return ApiResponse::success($c->fresh(), 'Conversation assigned to human');
    }

    public function createConversationsReleaseToAi(Request $request): Response
    {
        $c = $this->conversation($request);
        $ready = BusinessTrainingSession::where('business_id', $c->business_id)
            ->where(fn ($q) => $q->where('branch_id', $c->branch_id)->orWhereNull('branch_id'))
            ->where('status', 'published')->exists();
        $enabled = BusinessAiSetting::where('business_id', $c->business_id)
            ->where(fn ($q) => $q->where('branch_id', $c->branch_id)->orWhereNull('branch_id'))
            ->orderByRaw('branch_id IS NULL')->first()?->auto_reply_enabled;
        abort_unless($ready && $enabled, 422, 'Publish AI Training and enable AI auto-reply for this scope first.');
        $c->update(['handling_mode' => 'ai', 'human_takeover_at' => null, 'ai_enabled' => true]);

        return ApiResponse::success($c->fresh(), 'Conversation released to AI');
    }

    public function createBusinessesConversationsResolve(Request $request): Response
    {
        $c = $this->conversation($request);
        $c->update(['status' => 'resolved', 'resolved_at' => now()]);

        return ApiResponse::success($c->fresh(), 'Conversation resolved');
    }

    private function conversation(Request $request): WhatsappConversation
    {
        $b = $request->attributes->get('business');

        return WhatsappConversation::where('business_id', $b->id)->where('public_id', $request->route('conversation'))->firstOrFail();
    }

    private function serializeConversation(WhatsappConversation $c): array
    {
        return [
            'id' => $c->public_id,
            'status' => $c->status,
            'handling_mode' => $c->handling_mode,
            'ai_enabled' => $c->ai_enabled,
            'branch' => $c->branch ? ['id' => $c->branch->public_id, 'name' => $c->branch->name] : null,
            'whatsapp_account' => $c->whatsappAccount ? ['id' => $c->whatsappAccount->public_id, 'display_phone_number' => $c->whatsappAccount->display_phone_number, 'connection_status' => $c->whatsappAccount->connection_status] : null,
            'contact' => [
                'name' => $c->whatsappContact?->profile_name ?: $c->whatsappContact?->mobile,
                'mobile' => $this->displayMobile($c->whatsappContact?->mobile),
                'profile_picture_url' => $c->whatsappContact?->profile_picture_url,
            ],
            'assigned_to' => $c->assignedTo ? ['id' => $c->assignedTo->public_id, 'name' => $c->assignedTo->name] : null,
            'last_message' => $c->lastMessage ? ['id' => $c->lastMessage->public_id, 'text' => $c->lastMessage->text_body, 'type' => $c->lastMessage->message_type, 'direction' => $c->lastMessage->direction, 'status' => $c->lastMessage->status, 'created_at' => $c->lastMessage->created_at?->toISOString()] : null,
            'unread_count' => (int) ($c->unread_count ?? 0),
            'last_message_at' => $c->last_message_at?->toISOString(),
        ];
    }

    private function displayMobile(?string $mobile): ?string
    {
        if (! $mobile || ! preg_match('/^\d{10,15}$/', $mobile)) {
            return $mobile;
        }
        if (str_starts_with($mobile, '91') && strlen($mobile) === 12) {
            return '+91 '.substr($mobile, 2, 5).' '.substr($mobile, 7);
        }

        return '+'.$mobile;
    }
}
