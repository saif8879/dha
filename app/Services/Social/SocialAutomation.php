<?php

namespace App\Services\Social;

use App\Models\SocialAutomationRule;
use App\Models\SocialComment;
use App\Models\SocialConversation;
use App\Models\SocialMessage;
use App\Models\SocialSetting;
use App\Services\Billing\BundleWallet;
use App\Services\Billing\CreditLedgerService;
use App\Services\Billing\MonthlyBundle;
use App\Services\Notifications\MemberNotifier;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Automatic answers on Instagram. Every automation is switched on by the business and can be switched off per
 * conversation. Guards against loops and spam:
 *  - only messages from customers start automation (never echoes of the business's own messages);
 *  - one automatic answer per incoming message, and at most AI_REPLIES_PER_HOUR per conversation;
 *  - a person taking over (in Dhanode or by answering in the Instagram app) stops the AI for that conversation;
 *  - each comment gets at most one automatic reply, and one private message per author per post.
 */
class SocialAutomation
{
    public const AI_REPLIES_PER_HOUR = 12;

    public const DEFAULTS = [
        'instagram' => [
            'auto_reply' => false, 'ai_hours' => 'always', 'confidence_fallback' => true,
            'welcome_message' => null, 'away_message' => null,
            'business_hours' => ['enabled' => false, 'days' => [1, 2, 3, 4, 5, 6], 'start' => '09:00', 'end' => '19:00'],
            'escalation_keywords' => ['human', 'agent', 'call me', 'talk to someone', 'manager', 'insaan', 'baat karni hai', 'complaint'],
            'handoff_message' => 'Thanks! A team member will reply to you here shortly.',
            'fallback_message' => 'Could you share a little more detail so we can help you accurately? A team member can also take over.',
            'pause_ai_on_app_reply' => true, 'comment_ai_reply' => false, 'auto_hide_links' => false, 'hide_keywords' => [],
        ],
        'threads' => ['default_reply_control' => 'everyone', 'reply_ai_suggestions' => true],
    ];

    public function __construct(
        private readonly SocialInboxService $inbox,
        private readonly SocialAiService $ai,
        private readonly SocialEntitlements $entitlements,
    ) {}

    public function settings(int $businessId, string $provider): array
    {
        $saved = (array) SocialSetting::where('business_id', $businessId)->where('provider', $provider)->value('settings');

        return array_replace(self::DEFAULTS[$provider] ?? [], array_intersect_key($saved, self::DEFAULTS[$provider] ?? []));
    }

    public function saveSettings(int $businessId, string $provider, array $values): array
    {
        $settings = array_replace($this->settings($businessId, $provider), array_intersect_key($values, self::DEFAULTS[$provider]));
        SocialSetting::updateOrCreate(['business_id' => $businessId, 'provider' => $provider], ['settings' => $settings]);

        return $settings;
    }

    /** After a new customer message has been stored. */
    public function onMessage(SocialConversation $conversation, SocialMessage $inbound): void
    {
        // One automatic answer per incoming message, even when the webhook or job runs twice.
        if (! Cache::add('social-auto-'.$inbound->id, 1, now()->addDay())) {
            return;
        }
        $settings = $this->settings($conversation->business_id, 'instagram');
        $text = (string) $inbound->text;
        $first = $conversation->messages()->where('direction', 'inbound')->count() === 1;

        if ($conversation->handling_mode === 'human' || ! $conversation->ai_enabled) {
            $this->notifyTeam($conversation, 'New Instagram message', $text);

            return;
        }
        // Keyword rules come first: they are the business's own approved answers.
        $rule = SocialAutomationRule::where('business_id', $conversation->business_id)->where('provider', 'instagram')->where('trigger', 'dm_keyword')
            ->where('is_active', true)->where(fn ($q) => $q->whereNull('connection_id')->orWhere('connection_id', $conversation->connection_id))->orderBy('id')->get()
            ->first(fn (SocialAutomationRule $r) => $r->matches($text));
        if ($rule) {
            $rule->increment('times_used');
            match ($rule->action) {
                'escalate' => $this->escalate($conversation, $settings, 'Keyword "'.Str::limit(implode(', ', (array) $rule->keywords), 60).'"'),
                'ai_reply' => $this->aiReply($conversation, $settings),
                default => $this->send($conversation, (string) $rule->response_text, 'automation'),
            };

            return;
        }
        if ($this->wantsHuman($text, $settings)) {
            $this->escalate($conversation, $settings, 'Customer asked for a person');

            return;
        }
        $open = $this->withinHours($conversation->business_id, $settings);
        if (! $open && filled($settings['away_message']) && Cache::add('social-away-'.$conversation->id, 1, now()->addHours(12))) {
            $this->send($conversation, (string) $settings['away_message'], 'automation');
        }
        if ($first && filled($settings['welcome_message'])) {
            $this->send($conversation, (string) $settings['welcome_message'], 'automation');
        }
        if (! $settings['auto_reply'] || ($settings['ai_hours'] === 'outside_hours' && $open)) {
            $this->notifyTeam($conversation, 'New Instagram message', $text);

            return;
        }
        $this->aiReply($conversation, $settings);
    }

    /** After a new comment (Instagram) or reply/mention (Threads) has been stored. */
    public function onComment(SocialComment $comment): void
    {
        if ($comment->is_own || ! Cache::add('social-comment-auto-'.$comment->id, 1, now()->addDay())) {
            return;
        }
        $settings = $this->settings($comment->business_id, $comment->provider);
        $text = (string) $comment->text;
        if ($comment->provider === 'instagram' && $this->isSpam($text, $settings)) {
            rescue(fn () => $this->inbox->hideComment($comment, true, null), null, false);
            SocialAudit::record($comment->business_id, null, 'instagram', 'comment.auto_hidden', 'social_comment', $comment->id);

            return;
        }
        $rule = SocialAutomationRule::where('business_id', $comment->business_id)->where('provider', $comment->provider)->where('trigger', 'comment_keyword')
            ->where('is_active', true)->where(fn ($q) => $q->whereNull('connection_id')->orWhere('connection_id', $comment->connection_id))->orderBy('id')->get()
            ->first(fn (SocialAutomationRule $r) => $r->matches($text));
        if (! $rule) {
            if ($comment->provider === 'instagram' && ! empty($settings['comment_ai_reply']) && $this->entitlements->allowsAiReply($comment->business_id)) {
                rescue(fn () => $this->inbox->replyToComment($comment, $this->ai->commentReply($comment), null, true), null, false);
            }
            SocialNotifier::business($comment->business_id, $comment->provider, 'social_comment', 'New '.SocialEntitlements::label($comment->provider).' '.($comment->kind === 'mention' ? 'mention' : 'comment'),
                '@'.($comment->author_username ?: 'user').': '.Str::limit($text, 200));

            return;
        }
        $rule->forceFill(['times_used' => $rule->times_used + 1])->save();
        $comment->forceFill(['automation_rule_id' => $rule->id])->save();
        if ($rule->create_lead) {
            rescue(fn () => $this->inbox->commentLead($comment), null, false);
        }
        try {
            if ($rule->action === 'private_reply' && $comment->provider === 'instagram') {
                // One private message per author per post, so commenting again does not trigger another message.
                $already = $comment->author_id && SocialComment::where('connection_id', $comment->connection_id)->where('author_id', $comment->author_id)
                    ->where('provider_media_id', $comment->provider_media_id)->whereNotNull('private_reply_sent_at')->exists();
                if (! $already && filled($rule->response_text)) {
                    $this->inbox->privateReply($comment, (string) $rule->response_text, null, true);
                }
                if (filled($rule->comment_reply_text)) {
                    $this->inbox->replyToComment($comment, (string) $rule->comment_reply_text, null, true);
                }
            } elseif ($rule->action === 'ai_reply') {
                $this->inbox->replyToComment($comment, $this->ai->commentReply($comment), null, true);
            } elseif ($rule->action === 'reply' && filled($rule->response_text)) {
                $this->inbox->replyToComment($comment, (string) $rule->response_text, null, true);
            }
        } catch (ValidationException $e) {
            Log::info('Social comment automation not sent', ['comment' => $comment->public_id, 'reason' => collect($e->errors())->flatten()->first()]);
        }
    }

    private function aiReply(SocialConversation $conversation, array $settings): void
    {
        if (! $this->entitlements->allowsAiReply($conversation->business_id)) {
            $this->notifyTeam($conversation, 'Instagram message needs a reply', 'The plan\'s AI reply limit is used up, so the AI did not answer.');

            return;
        }
        $recent = $conversation->messages()->where('sender_type', 'ai')->where('created_at', '>=', now()->subHour())->count();
        if ($recent >= self::AI_REPLIES_PER_HOUR) {
            $this->escalate($conversation, $settings, 'Many automatic replies in one hour');

            return;
        }
        $rate = MonthlyBundle::rateUnits('ai_reply');
        if (app(BundleWallet::class)->available($conversation->business_id) < $rate) {
            $this->notifyTeam($conversation, 'Instagram message needs a reply', 'Not enough credits for an AI reply. Top up or answer it yourself.');

            return;
        }
        try {
            $result = $this->ai->reply($conversation);
        } catch (\Throwable $e) {
            Log::warning('Instagram AI reply failed', ['conversation' => $conversation->public_id, 'error' => class_basename($e)]);
            $this->notifyTeam($conversation, 'Instagram message needs a reply', 'The AI could not answer this message.');

            return;
        }
        $threshold = (float) ($this->ai->settings($conversation->business_id)?->confidence_threshold ?? 0);
        $text = $result['text'];
        $lowConfidence = $threshold > $result['confidence'] * 100;
        if ($lowConfidence) {
            if (! $settings['confidence_fallback']) {
                $this->notifyTeam($conversation, 'Instagram message needs a reply', 'The AI was not sure enough to answer.');

                return;
            }
            $text = (string) $settings['fallback_message'];
        }
        // A person may have taken over while the AI was writing.
        $conversation->refresh();
        if ($conversation->handling_mode !== 'ai' || ! $conversation->ai_enabled) {
            return;
        }
        $message = $this->send($conversation, $text, 'ai', $result['generation']->id);
        if ($message) {
            rescue(fn () => app(CreditLedgerService::class)->debitUnits($conversation->business_id, null, null, $rate, 'ai_reply', 'social_message', $message->public_id,
                'Instagram AI reply'), null, false);
            $result['generation']->update(['credits_charged' => 0]);
        }
        if ($lowConfidence) {
            $this->notifyTeam($conversation, 'Instagram message needs a person', 'The AI was not sure, so it asked the customer for more detail.');
        }
    }

    private function escalate(SocialConversation $conversation, array $settings, string $reason): void
    {
        $assignee = $conversation->assigned_to ?: $this->employee($conversation->business_id);
        $conversation->forceFill(['handling_mode' => 'human', 'human_takeover_at' => now(), 'assigned_to' => $assignee])->save();
        if (filled($settings['handoff_message'])) {
            $this->send($conversation, (string) $settings['handoff_message'], 'automation');
        }
        SocialAudit::record($conversation->business_id, null, 'instagram', 'conversation.escalated', 'social_conversation', $conversation->id, ['reason' => $reason]);
        SocialNotifier::business($conversation->business_id, 'instagram', 'social_escalation', 'Instagram customer wants a person',
            ($conversation->participant_username ? '@'.$conversation->participant_username : 'A customer').': '.$reason, 'social.inbox', $assignee);
    }

    private function send(SocialConversation $conversation, string $text, string $senderType, ?int $generationId = null): ?SocialMessage
    {
        try {
            return $this->inbox->sendMessage($conversation, $text, null, $senderType, $generationId);
        } catch (ValidationException $e) {
            Log::info('Instagram automatic message not sent', ['conversation' => $conversation->public_id, 'reason' => collect($e->errors())->flatten()->first()]);

            return null;
        }
    }

    private function notifyTeam(SocialConversation $conversation, string $title, string $text): void
    {
        SocialNotifier::business($conversation->business_id, 'instagram', 'social_message', $title,
            ($conversation->participant_username ? '@'.$conversation->participant_username.': ' : '').Str::limit($text, 200), 'social.inbox', $conversation->assigned_to);
    }

    private function wantsHuman(string $text, array $settings): bool
    {
        $text = mb_strtolower($text);
        foreach ((array) $settings['escalation_keywords'] as $keyword) {
            if (($keyword = mb_strtolower(trim((string) $keyword))) !== '' && str_contains($text, $keyword)) {
                return true;
            }
        }

        return false;
    }

    private function isSpam(string $text, array $settings): bool
    {
        $lower = mb_strtolower($text);
        if (! empty($settings['auto_hide_links']) && preg_match('~(https?://|www\.|\b[a-z0-9-]+\.(com|in|net|xyz|io|link|ly)\b)~i', $text)) {
            return true;
        }
        foreach ((array) $settings['hide_keywords'] as $word) {
            if (($word = mb_strtolower(trim((string) $word))) !== '' && str_contains($lower, $word)) {
                return true;
            }
        }

        return false;
    }

    public function withinHours(int $businessId, array $settings): bool
    {
        $hours = (array) $settings['business_hours'];
        if (empty($hours['enabled'])) {
            return true;
        }
        $now = Carbon::now(SocialPostService::timezone($businessId));
        if (! in_array($now->dayOfWeekIso, array_map('intval', (array) ($hours['days'] ?? [])), true)) {
            return false;
        }
        $time = $now->format('H:i');

        return $time >= ($hours['start'] ?? '00:00') && $time < ($hours['end'] ?? '23:59');
    }

    private function employee(int $businessId): ?int
    {
        return MemberNotifier::members($businessId, null, 'social.inbox')->pluck('user_id')
            ->sortBy(fn ($id) => DB::table('social_conversations')->where('assigned_to', $id)->where('status', 'open')->count())->first();
    }
}
