<?php

namespace App\Services\Social;

use App\Models\SocialConnection;
use App\Models\SocialMessage;
use App\Models\SocialPostDestination;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * What the business plan allows for Instagram and Threads. Super Admin > Plans can attach the instagram_* / threads_*
 * features to a plan: a feature switched off blocks that part, a limit value caps it. A plan without a rule uses the
 * defaults in config/instagram.php and config/threads.php. No price or plan is changed.
 */
class SocialEntitlements
{
    /** @return array<string, mixed> */
    public function for(int $businessId, string $provider): array
    {
        $planId = DB::table('subscriptions')->where('business_id', $businessId)->whereIn('status', ['active', 'trialing', 'trial'])->orderByDesc('id')->value('plan_id');
        $rules = $planId ? DB::table('plan_features')->join('features', 'features.id', '=', 'plan_features.feature_id')
            ->where('plan_features.plan_id', $planId)->where(fn ($q) => $q->where('features.code', 'like', $provider.'_%')->orWhere('features.code', 'social_ai_content'))
            ->get(['features.code', 'plan_features.is_enabled', 'plan_features.limit_value'])->keyBy('code') : collect();
        $enabled = fn (string $code) => ! $rules->has($code) || filter_var($rules[$code]->is_enabled, FILTER_VALIDATE_BOOLEAN);
        $limit = fn (string $code, int $default) => $rules->has($code)
            ? ($enabled($code) ? ($rules[$code]->limit_value !== null ? (int) $rules[$code]->limit_value : null) : 0)
            : $default;

        $plan = [
            'publishing' => $enabled($provider.'_publishing'),
            'accounts' => $limit($provider.'_accounts', (int) config($provider.'.defaults.accounts')),
            'monthly_posts' => $limit($provider.'_publishing', (int) config($provider.'.defaults.monthly_posts')),
            'scheduled_posts' => $limit($provider.'_scheduled_posts', (int) config($provider.'.defaults.scheduled_posts')),
            'analytics' => $provider !== 'facebook' && $enabled($provider.'_analytics'),
            'ai_content' => $enabled('social_ai_content'),
            'plan_rules' => $rules->isNotEmpty(),
            // Shown only: without an active plan the pages say "Needs a plan" instead of a limit like "0 / 300".
            'has_plan' => (bool) $planId,
        ];
        if ($provider === 'instagram') {
            $plan['messaging'] = $enabled('instagram_messaging');
            $plan['monthly_ai_replies'] = $limit('instagram_ai_replies', (int) config('instagram.defaults.monthly_ai_replies'));
        }

        return $plan;
    }

    public function usage(int $businessId, string $provider): array
    {
        $destinations = SocialPostDestination::where('business_id', $businessId)->where('provider', $provider);

        return [
            'accounts' => SocialConnection::where('business_id', $businessId)->where('provider', $provider)->where('status', '!=', 'disconnected')->count(),
            'monthly_posts' => (clone $destinations)->where('status', 'published')->where('published_at', '>=', now()->startOfMonth())->count(),
            'scheduled_posts' => (clone $destinations)->whereIn('status', ['scheduled', 'queued'])->count(),
            'monthly_ai_replies' => $provider === 'instagram' ? SocialMessage::where('business_id', $businessId)->where('sender_type', 'ai')
                ->where('created_at', '>=', now()->startOfMonth())->count() : 0,
        ];
    }

    /**
     * Refuses a connection the plan has no room for. Renewing a sign-in that already counts is not a new account:
     * $providerUserId (known after sign-in) leaves that account's own connection out of the count, and
     * $renewingUserId (before sign-in, when the account is not known yet) leaves out one connection of that person,
     * so someone whose sign-in expired can start reconnecting on a full plan. Signing in as another account is still
     * checked with $providerUserId when Instagram or Threads returns.
     */
    public function assertCanConnect(int $businessId, string $provider, ?string $providerUserId = null, ?int $renewingUserId = null): void
    {
        $plan = $this->for($businessId, $provider);
        $connections = SocialConnection::where('business_id', $businessId)->where('provider', $provider)->where('status', '!=', 'disconnected');
        $existing = (clone $connections)->when($providerUserId, fn ($q) => $q->where('provider_user_id', '!=', $providerUserId))->count();
        if ($renewingUserId !== null && (clone $connections)->where('user_id', $renewingUserId)->exists()) {
            $existing--;
        }
        if ($plan['accounts'] !== null && $existing >= $plan['accounts']) {
            throw ValidationException::withMessages(['plan' => 'Your plan allows '.$plan['accounts'].' connected '.self::label($provider).' account(s). Disconnect one first.']);
        }
    }

    /** Checked when publishing starts too, so a scheduled post never goes past the plan. */
    public function assertPublishing(int $businessId, string $provider, int $adding = 1): void
    {
        $plan = $this->for($businessId, $provider);
        if (! $plan['publishing']) {
            throw ValidationException::withMessages(['plan' => self::label($provider).' publishing is not part of your plan.']);
        }
        if ($plan['monthly_posts'] !== null && $this->usage($businessId, $provider)['monthly_posts'] + $adding > $plan['monthly_posts']) {
            throw ValidationException::withMessages(['plan' => 'This month\'s '.self::label($provider).' post limit of your plan ('.$plan['monthly_posts'].') is used up.']);
        }
    }

    public function assertCanSchedule(int $businessId, string $provider, int $adding = 1): void
    {
        $this->assertPublishing($businessId, $provider, 0);
        $plan = $this->for($businessId, $provider);
        if ($plan['scheduled_posts'] !== null && $this->usage($businessId, $provider)['scheduled_posts'] + $adding > $plan['scheduled_posts']) {
            throw ValidationException::withMessages(['plan' => 'Your plan allows '.$plan['scheduled_posts'].' scheduled '.self::label($provider).' posts at a time.']);
        }
    }

    public function allowsAiReply(int $businessId): bool
    {
        $plan = $this->for($businessId, 'instagram');
        if (! $plan['messaging']) {
            return false;
        }

        return $plan['monthly_ai_replies'] === null || $this->usage($businessId, 'instagram')['monthly_ai_replies'] < $plan['monthly_ai_replies'];
    }

    public static function label(string $provider): string
    {
        return match ($provider) {
            'threads' => 'Threads',
            'facebook' => 'Facebook',
            default => 'Instagram',
        };
    }
}
