<?php

namespace App\Services\LinkedIn;

use App\Models\LinkedInConnection;
use App\Models\LinkedInPost;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * What the business plan allows. Super Admin > Plans can attach the linkedin_* features to a plan:
 *  - a feature switched off blocks that part;
 *  - a limit value caps it.
 * A plan without any LinkedIn rule uses the limits in config/linkedin.php (no price or plan is changed).
 */
class LinkedInEntitlements
{
    /** @return array<string, mixed> */
    public function for(int $businessId): array
    {
        $planId = DB::table('subscriptions')->where('business_id', $businessId)->whereIn('status', ['active', 'trialing', 'trial'])
            ->orderByDesc('id')->value('plan_id');
        $rules = $planId ? DB::table('plan_features')->join('features', 'features.id', '=', 'plan_features.feature_id')
            ->where('plan_features.plan_id', $planId)->where('features.code', 'like', 'linkedin_%')
            ->get(['features.code', 'plan_features.is_enabled', 'plan_features.limit_value'])->keyBy('code') : collect();
        $enabled = fn (string $code) => ! $rules->has($code) || filter_var($rules[$code]->is_enabled, FILTER_VALIDATE_BOOLEAN);
        $limit = fn (string $code, int $default) => $rules->has($code) ? ($enabled($code) ? ($rules[$code]->limit_value !== null ? (int) $rules[$code]->limit_value : null) : 0) : $default;

        return [
            'publishing' => $enabled('linkedin_publishing'),
            'accounts' => $limit('linkedin_accounts', (int) config('linkedin.defaults.accounts')),
            'monthly_posts' => $limit('linkedin_publishing', (int) config('linkedin.defaults.monthly_posts')),
            'scheduled_posts' => $limit('linkedin_scheduled_posts', (int) config('linkedin.defaults.scheduled_posts')),
            'company_pages' => $enabled('linkedin_company_pages') && (bool) config('linkedin.organization_enabled'),
            'analytics' => $enabled('linkedin_analytics') && (bool) config('linkedin.analytics_enabled'),
            'ai' => $enabled('linkedin_ai'),
            'plan_rules' => $rules->isNotEmpty(),
        ];
    }

    public function usage(int $businessId): array
    {
        return [
            'accounts' => LinkedInConnection::where('business_id', $businessId)->where('status', '!=', 'disconnected')->count(),
            'monthly_posts' => LinkedInPost::where('business_id', $businessId)->where('status', 'published')->where('published_at', '>=', now()->startOfMonth())->count(),
            'scheduled_posts' => LinkedInPost::where('business_id', $businessId)->whereIn('status', ['scheduled', 'in_queue', 'queued'])->count(),
        ];
    }

    public function assertPublishing(int $businessId): void
    {
        $plan = $this->for($businessId);
        if (! $plan['publishing']) {
            throw ValidationException::withMessages(['plan' => 'LinkedIn publishing is not part of your plan. Upgrade the plan to publish.']);
        }
        if ($plan['monthly_posts'] !== null && $this->usage($businessId)['monthly_posts'] >= $plan['monthly_posts']) {
            throw ValidationException::withMessages(['plan' => 'This month\'s LinkedIn post limit of your plan ('.$plan['monthly_posts'].') is used up.']);
        }
    }

    public function assertCanSchedule(int $businessId, int $adding = 1): void
    {
        $this->assertPublishing($businessId);
        $plan = $this->for($businessId);
        if ($plan['scheduled_posts'] !== null && $this->usage($businessId)['scheduled_posts'] + $adding > $plan['scheduled_posts']) {
            throw ValidationException::withMessages(['plan' => 'Your plan allows '.$plan['scheduled_posts'].' scheduled LinkedIn posts at a time.']);
        }
    }

    /**
     * Refuses a connection the plan has no room for. Renewing a sign-in that already counts is not a new account:
     * $memberSub (known after LinkedIn sign-in) leaves that member's own connection out of the count, and
     * $renewingUserId (before sign-in, when the member is not known yet) leaves out one connection of that person,
     * so someone whose sign-in expired can start reconnecting on a full plan. Signing in as another member is still
     * checked with $memberSub when LinkedIn returns.
     */
    public function assertCanConnect(int $businessId, ?string $memberSub = null, ?int $renewingUserId = null): void
    {
        $plan = $this->for($businessId);
        $connections = LinkedInConnection::where('business_id', $businessId)->where('status', '!=', 'disconnected');
        $existing = (clone $connections)->when($memberSub, fn ($q) => $q->where('member_sub', '!=', $memberSub))->count();
        if ($renewingUserId !== null && (clone $connections)->where('user_id', $renewingUserId)->exists()) {
            $existing--;
        }
        if ($plan['accounts'] !== null && $existing >= $plan['accounts']) {
            throw ValidationException::withMessages(['plan' => 'Your plan allows '.$plan['accounts'].' connected LinkedIn account(s). Disconnect one first.']);
        }
    }
}
