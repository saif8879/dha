<?php

namespace App\Services\Social;

use App\Events\SocialInboxUpdated;
use App\Models\SocialComment;
use App\Models\SocialConnection;
use App\Models\SocialConversation;
use App\Models\SocialMessage;
use App\Models\User;
use App\Services\Notifications\MemberNotifier;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Instagram Direct messages and comments, and Threads replies and mentions: storing what Meta sends and sending
 * answers through the official APIs. The communication channel lives on the conversation (instagram_dm); how the
 * person became a lead stays on the lead's source. WhatsApp conversations are not touched.
 */
class SocialInboxService
{
    public function __construct(private readonly MetaGraphClient $client, private readonly SocialLeadService $leads) {}

    // ---- Instagram messages ------------------------------------------------------------------------------

    /** One entry of a "messages" webhook. Returns the new inbound message, or null for echoes and repeats. */
    public function receiveInstagramMessage(SocialConnection $c, array $item): ?SocialMessage
    {
        $message = (array) ($item['message'] ?? []);
        $mid = (string) ($message['mid'] ?? '');
        if ($mid === '' || ! empty($message['is_deleted'])) {
            return null;
        }
        $echo = ! empty($message['is_echo']);
        $participantId = (string) data_get($item, $echo ? 'recipient.id' : 'sender.id');
        if ($participantId === '' || in_array($participantId, array_filter([$c->provider_user_id, $c->alt_user_id]), true) && ! $echo) {
            return null;
        }
        $at = isset($item['timestamp']) ? Carbon::createFromTimestampMs((int) $item['timestamp']) : now();
        $attachments = collect((array) ($message['attachments'] ?? []))->map(fn ($a) => ['type' => (string) ($a['type'] ?? 'file'),
            'url' => SocialOAuthService::safeImageUrl(data_get($a, 'payload.url'))])->values()->all();

        return DB::transaction(function () use ($c, $item, $mid, $echo, $participantId, $at, $message, $attachments) {
            $conversation = $this->conversation($c, $participantId);
            if (SocialMessage::where('conversation_id', $conversation->id)->where('provider_message_id', $mid)->exists()) {
                // Our own sent message coming back as an echo, or a webhook Meta delivered twice.
                SocialMessage::where('conversation_id', $conversation->id)->where('provider_message_id', $mid)->where('status', 'sending')->update(['status' => 'sent']);

                return null;
            }
            $stored = SocialMessage::create([
                'public_id' => (string) Str::ulid(), 'business_id' => $c->business_id, 'conversation_id' => $conversation->id, 'provider_message_id' => $mid,
                'direction' => $echo ? 'outbound' : 'inbound', 'sender_type' => $echo ? 'human' : 'customer',
                'message_type' => $attachments ? ($attachments[0]['type'] === 'image' ? 'image' : 'attachment') : 'text',
                'text' => isset($message['text']) ? Str::limit((string) $message['text'], 4000, '') : null, 'attachments' => $attachments ?: null,
                'status' => $echo ? 'sent' : 'received', 'sent_at' => $at,
            ]);
            if ($echo) {
                // Someone answered from the Instagram app itself: AI steps back so it never talks over a person.
                $updates = ['last_message_at' => $at];
                if (data_get(app(SocialAutomation::class)->settings($c->business_id, 'instagram'), 'pause_ai_on_app_reply', true) && $conversation->handling_mode === 'ai') {
                    $updates += ['handling_mode' => 'human', 'human_takeover_at' => now()];
                }
                $conversation->forceFill($updates)->save();
            } else {
                $conversation->forceFill(['last_message_at' => $at, 'last_inbound_at' => $at, 'unread_count' => $conversation->unread_count + 1,
                    'status' => $conversation->status === 'closed' ? 'open' : $conversation->status])->save();
                $this->attachLead($conversation, (string) ($message['text'] ?? ''), data_get($item, 'message.referral') || data_get($item, 'referral') ? 'instagram_reel' : 'instagram_dm');
            }
            $this->broadcast($c->business_id, 'conversation', $conversation->public_id);

            return $echo ? null : $stored;
        });
    }

    /** Sends an Instagram message. Meta allows business replies for 24 hours after the person's last message. */
    public function sendMessage(SocialConversation $conversation, string $text, ?User $sender = null, string $senderType = 'human', ?int $generationId = null): SocialMessage
    {
        $text = trim($text);
        if ($text === '' || strlen($text) > (int) config('instagram.message_max_bytes', 1000)) {
            throw ValidationException::withMessages(['text' => 'Write a message of up to 1000 bytes (about 1000 English or 330 Hindi characters).']);
        }
        if (! $conversation->canReply()) {
            throw ValidationException::withMessages(['text' => 'Instagram allows replies only within 24 hours of the customer\'s last message. Wait for them to write again.']);
        }
        $c = $this->connection($conversation->connection);
        $message = SocialMessage::create(['public_id' => (string) Str::ulid(), 'business_id' => $conversation->business_id, 'conversation_id' => $conversation->id,
            'direction' => 'outbound', 'sender_type' => $senderType, 'sent_by' => $sender?->id, 'message_type' => 'text', 'text' => $text, 'status' => 'sending']);
        try {
            $response = $this->client->send('instagram', fn () => $this->client->request($c->access_token)->asJson()->post($this->client->url('instagram', 'me/messages'), [
                'recipient' => ['id' => $conversation->participant_id], 'message' => ['text' => $text],
            ]), action: 'sending the message');
        } catch (SocialApiException $e) {
            $message->forceFill(['status' => 'failed', 'error' => Str::limit(self::actionError($e), 495)])->save();
            if ($e->reconnect) {
                app(SocialOAuthService::class)->markReconnect($c, $e->getMessage());
            }
            throw ValidationException::withMessages(['text' => self::actionError($e)]);
        }
        $message->forceFill(['status' => 'sent', 'provider_message_id' => (string) $response->json('message_id') ?: null, 'sent_at' => now()])->save();
        $conversation->forceFill(['last_message_at' => now(), 'unread_count' => $sender ? 0 : $conversation->unread_count])->save();
        if ($conversation->lead_id && $sender) {
            DB::table('leads')->where('id', $conversation->lead_id)->update(['last_activity_at' => now()]);
        }
        $this->broadcast($conversation->business_id, 'conversation', $conversation->public_id);

        return $message;
    }

    public function takeover(SocialConversation $conversation, int $userId): void
    {
        $conversation->forceFill(['handling_mode' => 'human', 'human_takeover_at' => now(), 'assigned_to' => $conversation->assigned_to ?: $userId])->save();
        SocialAudit::record($conversation->business_id, $userId, 'instagram', 'conversation.takeover', 'social_conversation', $conversation->id);
    }

    public function release(SocialConversation $conversation, int $userId): void
    {
        $conversation->forceFill(['handling_mode' => 'ai', 'ai_enabled' => true, 'human_takeover_at' => null])->save();
        SocialAudit::record($conversation->business_id, $userId, 'instagram', 'conversation.released_to_ai', 'social_conversation', $conversation->id);
    }

    // ---- comments, replies, mentions ---------------------------------------------------------------------

    /** One "comments" change from the Instagram webhook. Returns null for repeats. */
    public function receiveInstagramComment(SocialConnection $c, array $value): ?SocialComment
    {
        $id = (string) ($value['id'] ?? '');
        if ($id === '') {
            return null;
        }
        $authorId = (string) data_get($value, 'from.id', '');

        return $this->storeComment($c, [
            'provider_comment_id' => $id, 'provider_media_id' => (string) data_get($value, 'media.id') ?: null,
            'parent_provider_id' => isset($value['parent_id']) ? (string) $value['parent_id'] : null, 'kind' => isset($value['parent_id']) ? 'reply' : 'comment',
            'media_product_type' => data_get($value, 'media.media_product_type'), 'author_id' => $authorId ?: null,
            'author_username' => data_get($value, 'from.username'), 'text' => (string) ($value['text'] ?? ''),
            'commented_at' => now(), 'is_own' => $authorId !== '' && in_array($authorId, array_filter([$c->provider_user_id, $c->alt_user_id]), true),
        ]);
    }

    /** A Threads reply or mention, from the webhook or from the regular sync. */
    public function receiveThreadsItem(SocialConnection $c, array $value, string $kind): ?SocialComment
    {
        $id = (string) ($value['id'] ?? '');
        if ($id === '') {
            return null;
        }
        $username = (string) ($value['username'] ?? '');

        return $this->storeComment($c, [
            'provider_comment_id' => $id, 'provider_media_id' => (string) (data_get($value, 'root_post.id') ?? data_get($value, 'replied_to.id') ?? '') ?: null,
            'parent_provider_id' => (string) (data_get($value, 'replied_to.id') ?? '') ?: null, 'kind' => $kind,
            'media_permalink' => SocialOAuthService::safeImageUrl($value['permalink'] ?? null), 'author_username' => $username ?: null,
            'text' => (string) ($value['text'] ?? ''), 'hidden' => ($value['hide_status'] ?? '') === 'HIDDEN',
            'commented_at' => isset($value['timestamp']) ? Carbon::parse($value['timestamp']) : now(),
            'is_own' => ! empty($value['is_reply_owned_by_me']) || ($username !== '' && strcasecmp($username, (string) $c->username) === 0),
        ]);
    }

    /** Public reply under a comment (Instagram) or a reply post (Threads). */
    public function replyToComment(SocialComment $comment, string $text, ?int $userId, bool $automated = false): SocialComment
    {
        $text = trim($text);
        if ($text === '' || mb_strlen($text) > ($comment->provider === 'threads' ? 500 : 2200)) {
            throw ValidationException::withMessages(['text' => 'Write a reply of up to '.($comment->provider === 'threads' ? 500 : 2200).' characters.']);
        }
        $c = $this->connection($comment->connection);
        try {
            if ($comment->provider === 'instagram') {
                $replyId = (string) $this->client->send('instagram', fn () => $this->client->request($c->access_token)->asForm()
                    ->post($this->client->url('instagram', $comment->provider_comment_id.'/replies'), ['message' => $text]), action: 'replying to the comment')->json('id');
            } else {
                $container = (string) $this->client->send('threads', fn () => $this->client->request($c->access_token)->asForm()->post($this->client->url('threads', $c->provider_user_id.'/threads'),
                    ['media_type' => 'TEXT', 'text' => $text, 'reply_to_id' => $comment->provider_comment_id]), action: 'preparing the reply')->json('id');
                $replyId = (string) $this->client->send('threads', fn () => $this->client->request($c->access_token)->asForm()->post($this->client->url('threads', $c->provider_user_id.'/threads_publish'),
                    ['creation_id' => $container]), creates: true, action: 'publishing the reply')->json('id');
            }
        } catch (SocialApiException $e) {
            throw ValidationException::withMessages(['text' => self::actionError($e)]);
        }
        $comment->forceFill(['replied_at' => now(), 'reply_text' => $text, 'reply_provider_id' => $replyId ?: null, 'status' => 'replied'])->save();
        SocialAudit::record($comment->business_id, $userId, $comment->provider, $automated ? 'comment.auto_replied' : 'comment.replied', 'social_comment', $comment->id);
        $this->broadcast($comment->business_id, 'comment', $comment->public_id);

        return $comment;
    }

    /**
     * Instagram "private reply": one direct message to the person who commented, within 7 days of the comment.
     * Meta allows only one; further messages only after the person answers.
     */
    public function privateReply(SocialComment $comment, string $text, ?int $userId, bool $automated = false): SocialComment
    {
        if ($comment->provider !== 'instagram') {
            throw ValidationException::withMessages(['text' => 'Private replies are available for Instagram comments only.']);
        }
        if ($comment->private_reply_sent_at) {
            throw ValidationException::withMessages(['text' => 'A private reply was already sent for this comment. Instagram allows only one.']);
        }
        if ($comment->commented_at && $comment->commented_at->lt(now()->subDays((int) config('instagram.private_reply_days', 7)))) {
            throw ValidationException::withMessages(['text' => 'Instagram allows a private reply only within 7 days of the comment.']);
        }
        $text = trim($text);
        if ($text === '' || strlen($text) > (int) config('instagram.message_max_bytes', 1000)) {
            throw ValidationException::withMessages(['text' => 'Write a message of up to 1000 bytes.']);
        }
        $c = $this->connection($comment->connection);
        // Marked first, so two workers cannot both send it.
        if (SocialComment::whereKey($comment->id)->whereNull('private_reply_sent_at')->update(['private_reply_sent_at' => now()]) !== 1) {
            throw ValidationException::withMessages(['text' => 'A private reply was already sent for this comment.']);
        }
        try {
            $this->client->send('instagram', fn () => $this->client->request($c->access_token)->asJson()->post($this->client->url('instagram', 'me/messages'), [
                'recipient' => ['comment_id' => $comment->provider_comment_id], 'message' => ['text' => $text],
            ]), creates: true, action: 'sending the private reply');
        } catch (SocialApiException $e) {
            if (! $e->uncertain) {
                SocialComment::whereKey($comment->id)->update(['private_reply_sent_at' => null]);
            }
            throw ValidationException::withMessages(['text' => self::actionError($e)]);
        }
        SocialAudit::record($comment->business_id, $userId, 'instagram', $automated ? 'comment.auto_private_reply' : 'comment.private_reply', 'social_comment', $comment->id);

        return $comment->fresh();
    }

    public function hideComment(SocialComment $comment, bool $hide, ?int $userId): SocialComment
    {
        $c = $this->connection($comment->connection);
        try {
            $comment->provider === 'instagram'
                ? $this->client->send('instagram', fn () => $this->client->request($c->access_token)->asForm()->post($this->client->url('instagram', $comment->provider_comment_id), ['hide' => $hide ? 'true' : 'false']), action: 'hiding the comment')
                : $this->client->send('threads', fn () => $this->client->request($c->access_token)->asForm()->post($this->client->url('threads', $comment->provider_comment_id.'/manage_reply'), ['hide' => $hide ? 'true' : 'false']), action: 'hiding the reply');
        } catch (SocialApiException $e) {
            throw ValidationException::withMessages(['comment' => self::actionError($e)]);
        }
        $comment->forceFill(['hidden' => $hide, 'status' => $hide ? 'hidden' : ($comment->replied_at ? 'replied' : 'new')])->save();
        SocialAudit::record($comment->business_id, $userId, $comment->provider, $hide ? 'comment.hidden' : 'comment.unhidden', 'social_comment', $comment->id);

        return $comment;
    }

    /** Instagram only: the owner of the post can delete a comment. Threads has no delete for other people's replies. */
    public function deleteComment(SocialComment $comment, ?int $userId): void
    {
        if ($comment->provider !== 'instagram') {
            throw ValidationException::withMessages(['comment' => 'Threads does not allow deleting other people\'s replies. Hide it instead.']);
        }
        $c = $this->connection($comment->connection);
        try {
            $this->client->send('instagram', fn () => $this->client->request($c->access_token)->delete($this->client->url('instagram', $comment->provider_comment_id)), action: 'deleting the comment');
        } catch (SocialApiException $e) {
            throw ValidationException::withMessages(['comment' => self::actionError($e)]);
        }
        $comment->forceFill(['status' => 'deleted', 'text' => null])->save();
        SocialAudit::record($comment->business_id, $userId, 'instagram', 'comment.deleted', 'social_comment', $comment->id);
    }

    /** Makes (or finds) the CRM lead for a comment author. Instagram authors are matched by account id, Threads by handle. */
    public function commentLead(SocialComment $comment, ?int $actorId = null): ?int
    {
        $external = $comment->provider === 'instagram' ? $comment->author_id : ($comment->author_username ? strtolower($comment->author_username) : null);
        if (! $external || $comment->is_own) {
            return null;
        }
        $source = $comment->provider === 'threads' ? ($comment->kind === 'mention' ? 'threads_mention' : 'threads_reply')
            : (strtoupper((string) $comment->media_product_type) === 'REELS' ? 'instagram_reel' : 'instagram_comment');
        $lead = $this->leads->upsert($comment->business_id, $source, $comment->provider, $comment->connection_id.':'.$external,
            ['username' => $comment->author_username, 'requirement' => $comment->text, 'actor_id' => $actorId, 'assigned_to' => $comment->assigned_to],
            '@'.($comment->author_username ?: 'user').': '.Str::limit((string) $comment->text, 500));
        $comment->forceFill(['lead_id' => $lead->id])->save();

        return $lead->id;
    }

    // ---- helpers -----------------------------------------------------------------------------------------

    private function storeComment(SocialConnection $c, array $data): ?SocialComment
    {
        if (SocialComment::where('connection_id', $c->id)->where('provider_comment_id', $data['provider_comment_id'])->exists()) {
            return null;
        }
        $comment = SocialComment::create($data + ['public_id' => (string) Str::ulid(), 'business_id' => $c->business_id, 'connection_id' => $c->id,
            'provider' => $c->provider, 'status' => $data['is_own'] ? 'own' : 'new', 'text' => Str::limit((string) $data['text'], 4000, '')]);
        $this->broadcast($c->business_id, 'comment', $comment->public_id);

        return $comment;
    }

    private function conversation(SocialConnection $c, string $participantId): SocialConversation
    {
        $conversation = SocialConversation::where('connection_id', $c->id)->where('participant_id', $participantId)->lockForUpdate()->first();
        if ($conversation) {
            return $conversation;
        }
        // Instagram's user profile API for messaging; name and username are optional, never required.
        $profile = $c->isUsable() ? (array) rescue(fn () => $this->client->send('instagram', fn () => $this->client->request($c->access_token)
            ->get($this->client->url('instagram', $participantId), ['fields' => 'name,username,profile_pic']), action: 'reading the sender profile')->json(), [], false) : [];
        $settings = app(SocialAutomation::class)->settings($c->business_id, 'instagram');

        return SocialConversation::create([
            'public_id' => (string) Str::ulid(), 'business_id' => $c->business_id, 'connection_id' => $c->id, 'provider' => 'instagram', 'channel' => 'instagram_dm',
            'participant_id' => $participantId, 'participant_username' => isset($profile['username']) ? Str::limit((string) $profile['username'], 95, '') : null,
            'participant_name' => isset($profile['name']) ? Str::limit((string) $profile['name'], 190, '') : null,
            'participant_picture_url' => SocialOAuthService::safeImageUrl($profile['profile_pic'] ?? null),
            'handling_mode' => 'ai', 'ai_enabled' => (bool) ($settings['auto_reply'] ?? false), 'status' => 'open',
        ]);
    }

    private function attachLead(SocialConversation $conversation, string $text, string $source): void
    {
        $lead = $this->leads->upsert($conversation->business_id, $conversation->lead_id ? 'instagram_dm' : $source, 'instagram',
            $conversation->connection_id.':'.$conversation->participant_id,
            ['name' => $conversation->participant_name, 'username' => $conversation->participant_username, 'requirement' => $text, 'assigned_to' => $conversation->assigned_to],
            'Instagram message: '.Str::limit($text !== '' ? $text : '[attachment]', 500));
        if (! $conversation->lead_id) {
            $conversation->forceFill(['lead_id' => $lead->id])->save();
        }
    }

    private function connection(?SocialConnection $c): SocialConnection
    {
        if (! $c || ! $c->isUsable()) {
            throw ValidationException::withMessages(['account' => 'The account must be reconnected before you can answer.']);
        }

        return $c;
    }

    /** Replies and comment actions are started by a person and are not retried by Dhanode, so the message must not promise a retry. */
    /**
     * Team members who can be given an Instagram chat or a comment: active members whose role includes the social inbox
     * (owners and admins always can). Assigning a chat to someone who cannot open the inbox would hide it from everyone.
     *
     * @return Collection<int, array{id: string, user_id: int, name: string, role: string}>
     */
    public static function assignableMembers(int $businessId): Collection
    {
        $members = MemberNotifier::members($businessId, null, 'social.inbox');
        $users = DB::table('users')->whereIn('id', $members->pluck('user_id'))->get(['id', 'public_id', 'name'])->keyBy('id');
        $roles = DB::table('roles')->whereIn('id', $members->pluck('role_id'))->pluck('name', 'id');

        return $members->filter(fn ($m) => $users->has($m->user_id))->unique('user_id')
            ->map(fn ($m) => ['id' => (string) $users[$m->user_id]->public_id, 'user_id' => (int) $m->user_id, 'name' => (string) $users[$m->user_id]->name,
                'role' => (string) ($roles[$m->role_id] ?? $m->role_code)])
            ->sortBy(fn ($m) => mb_strtolower($m['name']))->values();
    }

    public static function actionError(SocialApiException $e): string
    {
        return $e->retryable ? str_replace('It will be tried again automatically.', 'Try again in a few minutes.', $e->getMessage()) : $e->getMessage();
    }

    private function broadcast(int $businessId, string $kind, string $id): void
    {
        $public = DB::table('businesses')->where('id', $businessId)->value('public_id');
        DB::afterCommit(fn () => rescue(fn () => event(new SocialInboxUpdated((string) $public, $kind, $id)), null, false));
    }
}
