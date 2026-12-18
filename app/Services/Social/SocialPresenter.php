<?php

namespace App\Services\Social;

use App\Models\SocialAutomationRule;
use App\Models\SocialComment;
use App\Models\SocialConnection;
use App\Models\SocialConversation;
use App\Models\SocialMedia;
use App\Models\SocialMessage;
use App\Models\SocialPost;
use App\Models\SocialPostDestination;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** What the web and mobile screens receive. Tokens, secrets and internal ids are never included. */
final class SocialPresenter
{
    public static function connection(SocialConnection $c): array
    {
        $days = $c->expires_at ? (int) floor(now()->diffInDays($c->expires_at, false)) : null;

        return [
            'id' => $c->public_id, 'provider' => $c->provider, 'username' => $c->username, 'name' => $c->name, 'picture_url' => $c->profile_picture_url,
            'account_type' => $c->account_type, 'followers' => $c->followers_count, 'media_count' => $c->media_count,
            'status' => $c->status === 'connected' && $c->expires_at?->isPast() ? 'expired' : $c->status,
            'health' => match (true) {
                $c->status === 'disconnected' => 'disconnected',
                $c->status !== 'connected' || $c->expires_at?->isPast() => 'reconnect_required',
                $days !== null && $days <= 7 => 'expiring',
                filled($c->last_error) => 'warning',
                default => 'healthy',
            },
            'scopes' => array_values((array) $c->scopes), 'expires_at' => $c->expires_at?->toIso8601String(), 'expires_in_days' => $days,
            'webhooks' => $c->provider === 'instagram' ? ($c->webhook_error ? 'error' : ($c->webhook_subscribed_at ? 'subscribed' : 'not_subscribed')) : null,
            'webhook_error' => $c->webhook_error, 'last_checked_at' => $c->last_checked_at?->toIso8601String(), 'last_synced_at' => $c->last_synced_at?->toIso8601String(),
            'last_error' => $c->last_error, 'connected_at' => $c->created_at?->toIso8601String(),
        ];
    }

    public static function post(SocialPost $p, bool $full = false): array
    {
        $p->loadMissing(['destinations.connection', 'media']);
        $tz = $p->timezone ?: 'Asia/Kolkata';

        return array_filter([
            'id' => $p->public_id, 'title' => $p->title, 'caption' => $p->caption, 'status' => $p->status, 'source' => $p->source,
            'timezone' => $tz, 'scheduled_at' => $p->scheduled_at?->toIso8601String(), 'scheduled_local' => $p->scheduled_at?->copy()->setTimezone($tz)->format('Y-m-d\TH:i'),
            'published_at' => $p->published_at?->toIso8601String(), 'approved_at' => $p->approved_at?->toIso8601String(),
            'options' => Arr::only((array) $p->metadata, ['thread_parts', 'alt_text', 'link_attachment', 'topic_tag', 'reply_control', 'share_to_feed', 'thumb_offset']),
            'destinations' => $p->destinations->map(fn ($d) => self::destination($d, $full))->values(),
            'media' => $p->media->map(fn ($m) => self::media($m, $p))->values(),
            'created_at' => $p->created_at?->toIso8601String(), 'updated_at' => $p->updated_at?->toIso8601String(),
        ], fn ($v) => $v !== null);
    }

    public static function destination(SocialPostDestination $d, bool $full = false): array
    {
        $data = [
            'id' => $d->public_id, 'provider' => $d->provider, 'format' => $d->format, 'caption' => $d->caption, 'options' => $d->options,
            'account' => $d->connection ? ['id' => $d->connection->public_id, 'username' => $d->connection->username, 'picture_url' => $d->connection->profile_picture_url, 'status' => $d->connection->status] : null,
            'status' => $d->status, 'permalink' => $d->permalink, 'provider_post_id' => $d->provider_post_id, 'published_at' => $d->published_at?->toIso8601String(),
            'attempts' => $d->attempts, 'error_code' => $d->error_code, 'error' => $d->last_error, 'next_attempt_at' => $d->next_attempt_at?->toIso8601String(),
            'can_retry' => $d->status === 'failed', 'can_cancel' => in_array($d->status, ['pending', 'scheduled', 'queued'], true) && ! $d->publish_requested_at,
        ];
        if ($full) {
            $data['attempts_log'] = $d->attemptsLog()->latest('id')->limit(20)->get()->map(fn ($a) => ['stage' => $a->stage, 'outcome' => $a->outcome, 'http_status' => $a->http_status,
                'error_code' => $a->error_code, 'message' => $a->message, 'at' => $a->created_at?->toIso8601String()])->values();
        }

        return $data;
    }

    public static function media(SocialMedia $m, SocialPost $p): array
    {
        return ['id' => $m->public_id, 'kind' => $m->kind, 'role' => $m->role, 'name' => $m->original_name, 'mime' => $m->mime, 'size_bytes' => $m->size_bytes,
            'width' => $m->width, 'height' => $m->height, 'duration_seconds' => $m->duration_seconds,
            'url' => '/api/v1/businesses/'.DB::table('businesses')->where('id', $p->business_id)->value('public_id').'/social/posts/'.$p->public_id.'/media/'.$m->public_id.'/file'];
    }

    public static function conversation(SocialConversation $c): array
    {
        return [
            'id' => $c->public_id, 'channel' => $c->channel, 'provider' => $c->provider,
            'account' => $c->connection ? ['id' => $c->connection->public_id, 'username' => $c->connection->username] : null,
            'participant' => ['username' => $c->participant_username, 'name' => $c->participant_name, 'picture_url' => $c->participant_picture_url],
            'lead_id' => $c->lead_id ? DB::table('leads')->where('id', $c->lead_id)->value('public_id') : null,
            'assigned_to' => $c->assigned_to ? DB::table('users')->where('id', $c->assigned_to)->first(['public_id', 'name']) : null,
            'handling_mode' => $c->handling_mode, 'ai_enabled' => $c->ai_enabled, 'status' => $c->status, 'unread_count' => $c->unread_count, 'tags' => array_values((array) $c->tags),
            'can_reply' => $c->canReply(), 'reply_window_ends_at' => $c->last_inbound_at?->copy()->addHours((int) config('instagram.messaging_window_hours', 24))->toIso8601String(),
            'last_message_at' => $c->last_message_at?->toIso8601String(), 'ai_summary' => $c->ai_summary,
            'last_message' => ($m = $c->messages()->latest('id')->first()) ? Str::limit((string) ($m->text ?? '['.$m->message_type.']'), 120) : null,
        ];
    }

    public static function message(SocialMessage $m): array
    {
        return ['id' => $m->public_id, 'direction' => $m->direction, 'sender_type' => $m->sender_type, 'type' => $m->message_type, 'text' => $m->text,
            'attachments' => $m->attachments, 'status' => $m->status, 'error' => $m->error, 'sent_at' => ($m->sent_at ?? $m->created_at)?->toIso8601String()];
    }

    public static function comment(SocialComment $c): array
    {
        return [
            'id' => $c->public_id, 'provider' => $c->provider, 'kind' => $c->kind, 'account' => $c->connection ? ['id' => $c->connection->public_id, 'username' => $c->connection->username] : null,
            'media_id' => $c->provider_media_id, 'media_type' => $c->media_product_type, 'permalink' => $c->media_permalink,
            'author' => $c->author_username, 'text' => $c->text, 'commented_at' => ($c->commented_at ?? $c->created_at)?->toIso8601String(),
            'status' => $c->status, 'hidden' => $c->hidden, 'is_own' => $c->is_own, 'reply_text' => $c->reply_text, 'replied_at' => $c->replied_at?->toIso8601String(),
            'private_reply_sent' => (bool) $c->private_reply_sent_at, 'can_private_reply' => $c->provider === 'instagram' && ! $c->private_reply_sent_at
                && (! $c->commented_at || $c->commented_at->gt(now()->subDays(7))) && ! $c->is_own,
            'lead_id' => $c->lead_id ? DB::table('leads')->where('id', $c->lead_id)->value('public_id') : null,
            'assigned_to' => $c->assigned_to ? DB::table('users')->where('id', $c->assigned_to)->first(['public_id', 'name']) : null,
        ];
    }

    public static function rule(SocialAutomationRule $r): array
    {
        return ['id' => $r->public_id, 'provider' => $r->provider, 'trigger' => $r->trigger, 'keywords' => $r->keywords, 'match_type' => $r->match_type,
            'action' => $r->action, 'response_text' => $r->response_text, 'comment_reply_text' => $r->comment_reply_text, 'create_lead' => $r->create_lead,
            'is_active' => $r->is_active, 'times_used' => $r->times_used,
            'account_id' => $r->connection_id ? SocialConnection::whereKey($r->connection_id)->value('public_id') : null];
    }
}
