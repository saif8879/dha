<?php

namespace App\Services\Marketing;

use App\Models\SocialConnection;
use App\Services\Auth\RbacService;
use App\Services\LinkedIn\LinkedInOAuthService;
use App\Services\Social\SocialEntitlements;
use App\Services\Social\SocialOAuthService;
use App\Services\YouTube\YouTubePublishing;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The Marketing overview: one read-only summary of every channel Dhanode really connects to (Instagram,
 * Threads, LinkedIn, YouTube and Meta Ads), for the chosen dates. Every number comes from Dhanode's own
 * tables; nothing is estimated. A channel the person's role cannot open is left out, and a number Dhanode
 * does not have (for example ad results before any are synced) is shown as not available, never as zero.
 */
final class MarketingOverview
{
    public const RANGES = ['today' => 'Today', '7d' => '7 days', '30d' => '30 days', '90d' => '90 days', 'custom' => 'Custom'];

    /** The longest custom range, so one request never reads years of posts. */
    public const MAX_DAYS = 366;

    /** Rows read for the activity chart per channel; enough for any real business, and a hard stop for odd ones. */
    private const CHART_ROWS = 5000;

    public function __construct(private readonly RbacService $rbac) {}

    /** Which channels this person's role can open. */
    public function channels(array $permissions): array
    {
        return [
            'social' => $this->rbac->allows($permissions, 'social.view'),
            'linkedin' => $this->rbac->allows($permissions, 'linkedin.view'),
            'youtube' => $this->rbac->allows($permissions, 'videos.create'),
            'meta' => $this->rbac->allows($permissions, 'meta.view'),
        ];
    }

    /**
     * The chosen dates as whole days in the business time zone. Unknown or broken input falls back to 30 days.
     *
     * @return array{key: string, from: CarbonImmutable, to: CarbonImmutable, days: int, label: string}
     */
    public static function period(?string $range, ?string $from, ?string $to, string $tz): array
    {
        $today = CarbonImmutable::now($tz)->startOfDay();
        $key = array_key_exists((string) $range, self::RANGES) ? (string) $range : '30d';
        if ($key === 'custom') {
            $start = self::day($from, $tz);
            $end = self::day($to, $tz);
            if (! $start || ! $end || $start->gt($end) || $start->diffInDays($end) >= self::MAX_DAYS) {
                $key = '30d';
            } else {
                $end = $end->min($today);
                $start = $start->min($end);
            }
        }
        if ($key !== 'custom') {
            $end = $today;
            $start = match ($key) { 'today' => $today, '7d' => $today->subDays(6), '90d' => $today->subDays(89), default => $today->subDays(29) };
        }
        $days = (int) $start->diffInDays($end) + 1;
        $label = $key === 'today' ? 'Today' : ($key === 'custom'
            ? $start->format('j M Y').' – '.$end->format('j M Y')
            : 'Last '.self::RANGES[$key]);

        return ['key' => $key, 'from' => $start, 'to' => $end->endOfDay(), 'days' => $days, 'label' => $label];
    }

    private static function day(?string $value, string $tz): ?CarbonImmutable
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        try {
            $day = CarbonImmutable::createFromFormat('!Y-m-d', $value, $tz);
        } catch (\Throwable) {
            return null;
        }

        return $day && $day->format('Y-m-d') === $value ? $day : null;
    }

    /** @return array<string, mixed> everything the overview page shows */
    public function build(int $businessId, array $permissions, array $period, string $tz): array
    {
        $can = $this->channels($permissions);
        $from = $period['from']->utc();
        $to = $period['to']->utc();
        $now = CarbonImmutable::now();
        $soon = $now->addDays(7);
        $channels = $attention = $upcoming = [];
        $series = [];
        $totals = ['accounts' => 0, 'accounts_attention' => 0, 'published' => 0, 'scheduled' => 0, 'failed' => 0, 'drafts' => 0, 'followers' => null];

        if ($can['social']) {
            $connections = SocialConnection::query()->where('business_id', $businessId)
                ->get(['id', 'provider', 'username', 'name', 'status', 'expires_at', 'followers_count']);
            $destinations = DB::table('social_post_destinations')->where('business_id', $businessId);
            $publishedRows = (clone $destinations)->where('status', 'published')->whereBetween('published_at', [$from, $to])
                ->orderByDesc('published_at')->limit(self::CHART_ROWS)->get(['provider', 'published_at']);
            $failedByProvider = (clone $destinations)->whereIn('status', ['failed', 'verification_required'])->whereBetween('updated_at', [$from, $to])
                ->selectRaw('provider, count(*) as n')->groupBy('provider')->pluck('n', 'provider');
            $scheduled = DB::table('social_posts')->where('business_id', $businessId)->where('status', 'scheduled')->where('scheduled_at', '>=', $now);
            $scheduledByProvider = DB::table('social_post_destinations')->join('social_posts', 'social_posts.id', '=', 'social_post_destinations.post_id')
                ->where('social_posts.business_id', $businessId)->where('social_posts.status', 'scheduled')->where('social_posts.scheduled_at', '>=', $now)
                ->selectRaw('social_post_destinations.provider, count(distinct social_posts.id) as n')->groupBy('social_post_destinations.provider')->pluck('n', 'provider');
            $drafts = DB::table('social_posts')->where('business_id', $businessId)->where('status', 'draft')->count();
            $totals['drafts'] += $drafts;
            $totals['scheduled'] += (clone $scheduled)->count();

            foreach (SocialConnection::PUBLISHING_PROVIDERS as $provider) {
                $mine = $connections->where('provider', $provider);
                $live = $mine->where('status', 'connected');
                $needs = $mine->filter(fn ($c) => $c->status !== 'connected' || ($c->expires_at && $c->expires_at->lt($soon)));
                $published = $publishedRows->where('provider', $provider)->count();
                $followers = $live->whereNotNull('followers_count')->sum('followers_count');
                $hasFollowers = $live->whereNotNull('followers_count')->isNotEmpty();
                $configured = SocialOAuthService::configured($provider);
                $series[$provider] = $publishedRows->where('provider', $provider)->pluck('published_at');
                $totals['accounts'] += $live->count();
                $totals['accounts_attention'] += $needs->count();
                $totals['published'] += $published;
                $totals['failed'] += (int) ($failedByProvider[$provider] ?? 0);
                if ($hasFollowers) {
                    $totals['followers'] = ($totals['followers'] ?? 0) + $followers;
                }
                $channels[] = [
                    'key' => $provider, 'pf' => $provider, 'name' => $provider === 'facebook' ? 'Facebook Pages' : SocialEntitlements::label($provider),
                    'href' => $provider === 'facebook' ? route('admin.social', ['tab' => 'accounts']) : route('admin.'.$provider),
                    'state' => $live->isNotEmpty() ? 'on' : ($configured || $mine->isNotEmpty() ? 'off' : 'setup'),
                    'sub' => $live->isNotEmpty() ? $this->accountNames($live->map(fn ($c) => $c->username ? '@'.$c->username : $c->name)) : ($configured ? 'No account connected' : 'Not available yet'),
                    'stats' => array_filter([
                        'Published' => $published,
                        'Scheduled' => (int) ($scheduledByProvider[$provider] ?? 0),
                        'Followers' => $hasFollowers ? $followers : null,
                    ], fn ($v) => $v !== null),
                    'attention' => $needs->count(),
                ];
                foreach ($needs as $c) {
                    $who = $c->username ? '@'.$c->username : ($c->name ?: 'an account');
                    $attention[] = ['tone' => $c->status === 'connected' ? 'warn' : 'bad', 'pf' => $provider,
                        'text' => $c->status === 'connected' ? ucfirst($provider)." access for {$who} ".self::ends($c->expires_at) : ucfirst($provider)." account {$who} needs reconnecting",
                        'href' => route('admin.social', ['tab' => 'accounts']), 'action' => 'Reconnect'];
                }
            }
            $failed = (int) $failedByProvider->sum();
            if ($failed) {
                $attention[] = ['tone' => 'bad', 'pf' => 'mixed', 'text' => $failed.' social '.($failed === 1 ? 'post failed or needs' : 'posts failed or need').' checking', 'href' => route('admin.social', ['tab' => 'history']), 'action' => 'Review'];
            }
            DB::table('social_posts')->where('business_id', $businessId)->where('status', 'scheduled')->where('scheduled_at', '>=', $now)
                ->orderBy('scheduled_at')->limit(8)->get(['id', 'title', 'caption', 'scheduled_at'])
                ->each(function ($p) use (&$upcoming, $tz) {
                    $providers = DB::table('social_post_destinations')->where('post_id', $p->id)->distinct()->pluck('provider');
                    $upcoming[] = ['at' => CarbonImmutable::parse($p->scheduled_at)->setTimezone($tz), 'pf' => $providers->count() === 1 ? $providers->first() : 'mixed',
                        'channel' => $providers->map(fn ($x) => ucfirst($x))->join(' + ') ?: 'Social', 'title' => $this->snippet($p->title ?: $p->caption),
                        'href' => route('admin.social', ['tab' => 'calendar'])];
                });
        }

        if ($can['linkedin']) {
            $connections = DB::table('linkedin_connections')->where('business_id', $businessId)->get(['name', 'status', 'expires_at']);
            $live = $connections->where('status', 'connected');
            $needs = $connections->filter(fn ($c) => $c->status !== 'connected' || ($c->expires_at && CarbonImmutable::parse($c->expires_at)->lt($soon)));
            $posts = DB::table('linkedin_posts')->where('business_id', $businessId);
            $publishedRows = (clone $posts)->where('status', 'published')->whereBetween('published_at', [$from, $to])->orderByDesc('published_at')->limit(self::CHART_ROWS)->pluck('published_at');
            $scheduledCount = (clone $posts)->where('status', 'scheduled')->where('scheduled_at', '>=', $now)->count();
            $failed = (clone $posts)->whereIn('status', ['failed', 'verification_required'])->whereBetween('updated_at', [$from, $to])->count();
            $series['linkedin'] = $publishedRows;
            $totals['accounts'] += $live->count();
            $totals['accounts_attention'] += $needs->count();
            $totals['published'] += $publishedRows->count();
            $totals['scheduled'] += $scheduledCount;
            $totals['failed'] += $failed;
            $totals['drafts'] += (clone $posts)->where('status', 'draft')->count();
            $configured = LinkedInOAuthService::configured();
            $channels[] = [
                'key' => 'linkedin', 'pf' => 'linkedin', 'name' => 'LinkedIn', 'href' => route('admin.linkedin'),
                'state' => $live->isNotEmpty() ? 'on' : ($configured || $connections->isNotEmpty() ? 'off' : 'setup'),
                'sub' => $live->isNotEmpty() ? $this->accountNames($live->pluck('name')) : ($configured ? 'No profile connected' : 'Not available yet'),
                'stats' => ['Published' => $publishedRows->count(), 'Scheduled' => $scheduledCount],
                'attention' => $needs->count(),
            ];
            foreach ($needs as $c) {
                $attention[] = ['tone' => $c->status === 'connected' ? 'warn' : 'bad', 'pf' => 'linkedin',
                    'text' => $c->status === 'connected' ? "LinkedIn access for {$c->name} ".self::ends($c->expires_at) : "LinkedIn profile {$c->name} needs reconnecting",
                    'href' => route('admin.linkedin'), 'action' => 'Reconnect'];
            }
            if ($failed) {
                $attention[] = ['tone' => 'bad', 'pf' => 'linkedin', 'text' => $failed.' LinkedIn '.($failed === 1 ? 'post' : 'posts').' failed or need checking', 'href' => route('admin.linkedin'), 'action' => 'Review'];
            }
            (clone $posts)->where('status', 'scheduled')->where('scheduled_at', '>=', $now)->orderBy('scheduled_at')->limit(8)->get(['title', 'commentary', 'scheduled_at'])
                ->each(function ($p) use (&$upcoming, $tz) {
                    $upcoming[] = ['at' => CarbonImmutable::parse($p->scheduled_at)->setTimezone($tz), 'pf' => 'linkedin', 'channel' => 'LinkedIn',
                        'title' => $this->snippet($p->title ?: $p->commentary), 'href' => route('admin.linkedin')];
                });
        }

        if ($can['youtube']) {
            $connections = DB::table('youtube_connections')->where('business_id', $businessId)->get(['channel_title', 'status']);
            $live = $connections->where('status', 'connected');
            $posts = DB::table('youtube_posts')->where('business_id', $businessId);
            $uploads = (clone $posts)->whereIn('status', ['uploaded', 'uploaded_private', 'scheduled', 'published'])->whereBetween('updated_at', [$from, $to])
                ->orderByDesc('updated_at')->limit(self::CHART_ROWS)->pluck('updated_at');
            $failed = (clone $posts)->where('status', 'failed')->whereBetween('updated_at', [$from, $to])->count();
            $premieres = (clone $posts)->where('status', 'scheduled')->where('publish_at', '>=', $now);
            $series['youtube'] = $uploads;
            $totals['accounts'] += $live->count();
            $totals['published'] += $uploads->count();
            $totals['scheduled'] += (clone $premieres)->count();
            $totals['failed'] += $failed;
            $configured = app(YouTubePublishing::class)->configured();
            $channels[] = [
                'key' => 'youtube', 'pf' => 'youtube', 'name' => 'YouTube', 'href' => route('admin.youtube.index'),
                'state' => $live->isNotEmpty() ? 'on' : ($configured || $connections->isNotEmpty() ? 'off' : 'setup'),
                'sub' => $live->isNotEmpty() ? $this->accountNames($live->pluck('channel_title')) : ($configured ? 'No channel connected' : 'Not available yet'),
                'stats' => ['Uploaded' => $uploads->count(), 'Scheduled' => (clone $premieres)->count()],
                'attention' => 0,
            ];
            if ($failed) {
                $attention[] = ['tone' => 'bad', 'pf' => 'youtube', 'text' => $failed.' YouTube '.($failed === 1 ? 'upload' : 'uploads').' failed', 'href' => route('admin.youtube.index'), 'action' => 'Review'];
            }
            (clone $premieres)->orderBy('publish_at')->limit(8)->get(['title', 'publish_at'])->each(function ($p) use (&$upcoming, $tz) {
                $upcoming[] = ['at' => CarbonImmutable::parse($p->publish_at)->setTimezone($tz), 'pf' => 'youtube', 'channel' => 'YouTube', 'title' => $this->snippet($p->title), 'href' => route('admin.youtube.index')];
            });
        }

        $ads = $can['meta'] ? $this->ads($businessId, $period, $from, $to, $soon, $channels, $attention) : null;

        usort($upcoming, fn ($a, $b) => $a['at'] <=> $b['at']);

        return [
            'can' => $can,
            'channels' => $channels,
            'totals' => $totals,
            'chart' => $this->chart($series, $period, $tz),
            'upcoming' => array_slice($upcoming, 0, 8),
            'attention' => $attention,
            'ads' => $ads,
        ];
    }

    /** Meta Ads: connection, campaigns, synced results (if any) and Lead Ads leads, for the chosen dates. */
    private function ads(int $businessId, array $period, CarbonImmutable $from, CarbonImmutable $to, CarbonImmutable $soon, array &$channels, array &$attention): array
    {
        $accounts = DB::table('social_accounts')->where('business_id', $businessId)->where('provider', 'meta')->get(['account_name', 'status', 'token_expires_at']);
        $live = $accounts->where('status', 'connected');
        $adAccounts = DB::table('ad_accounts')->where('business_id', $businessId)->where('status', 'active')->count();
        $campaigns = DB::table('ad_campaigns')->where('business_id', $businessId)->selectRaw('lower(status) as s, count(*) as n')->groupBy(DB::raw('lower(status)'))->pluck('n', 's');
        $insights = DB::table('ad_insights_daily')->where('business_id', $businessId)
            ->whereBetween('insight_date', [$period['from']->toDateString(), $period['to']->toDateString()])
            ->selectRaw('currency, count(*) as days, sum(impressions) as impressions, sum(reach) as reach, sum(clicks) as clicks, sum(spend_minor) as spend_minor, sum(leads) as leads, sum(conversions) as conversions, sum(revenue_minor) as revenue_minor')
            ->groupBy('currency')->get();
        $leadEvents = DB::table('ad_lead_events')->where('business_id', $businessId)->whereBetween('received_at', [$from, $to]);
        $leads = (clone $leadEvents)->count();
        $stuck = DB::table('ad_lead_events')->where('business_id', $businessId)->whereIn('processing_status', ['failed', 'pending_mapping'])->count();

        foreach ($accounts->filter(fn ($a) => $a->status !== 'connected' || ($a->token_expires_at && CarbonImmutable::parse($a->token_expires_at)->lt($soon))) as $a) {
            $attention[] = ['tone' => $a->status === 'connected' ? 'warn' : 'bad', 'pf' => 'meta',
                'text' => $a->status === 'connected' ? "Meta access for {$a->account_name} ".self::ends($a->token_expires_at) : "Meta account {$a->account_name} needs reconnecting",
                'href' => route('admin.meta-ads.social-accounts'), 'action' => 'Reconnect'];
        }
        if ($stuck) {
            $attention[] = ['tone' => 'warn', 'pf' => 'meta', 'text' => $stuck.' Lead Ads '.($stuck === 1 ? 'lead was' : 'leads were').' not saved to Leads', 'href' => route('admin.meta-ads.ad-lead-events'), 'action' => 'Review'];
        }

        $result = null;
        if ($insights->count() === 1 && $insights->first()->days > 0) {
            $i = $insights->first();
            $spend = (int) $i->spend_minor;
            $result = [
                'currency' => $i->currency, 'spend_minor' => $spend, 'impressions' => (int) $i->impressions, 'reach' => (int) $i->reach, 'clicks' => (int) $i->clicks,
                'leads' => (int) $i->leads, 'conversions' => (int) $i->conversions,
                'ctr' => $i->impressions > 0 ? round($i->clicks * 100 / $i->impressions, 2) : null,
                'cpc_minor' => $i->clicks > 0 ? intdiv($spend, (int) $i->clicks) : null,
                'cpl_minor' => $i->leads > 0 ? intdiv($spend, (int) $i->leads) : null,
                'roas' => $spend > 0 && $i->revenue_minor > 0 ? round($i->revenue_minor / $spend, 2) : null,
            ];
        }
        $active = (int) ($campaigns['active'] ?? 0);
        $paused = (int) ($campaigns['paused'] ?? 0);
        $drafts = (int) ($campaigns['draft'] ?? 0);
        $channels[] = [
            'key' => 'meta', 'pf' => 'meta', 'name' => 'FB & Insta Ads', 'href' => route('admin.meta-ads.campaign-list'),
            'state' => $live->isNotEmpty() ? 'on' : 'off',
            'sub' => $live->isNotEmpty() ? $this->accountNames($live->pluck('account_name')).' · '.$adAccounts.' ad '.($adAccounts === 1 ? 'account' : 'accounts') : 'Facebook not connected',
            'stats' => ['Active' => $active, 'Paused' => $paused, 'Drafts' => $drafts],
            'attention' => 0,
        ];

        return [
            'connected' => $live->isNotEmpty(), 'ad_accounts' => $adAccounts,
            'campaigns' => ['active' => $active, 'paused' => $paused, 'draft' => $drafts, 'total' => (int) $campaigns->sum()],
            'lead_events' => $leads,
            'results' => $result,
            'several_currencies' => $insights->count() > 1,
        ];
    }

    /**
     * Published posts per day (per week for long ranges), split by channel, in the business time zone.
     *
     * @param  array<string, Collection>  $series
     */
    private function chart(array $series, array $period, string $tz): ?array
    {
        if (! $series) {
            return null;
        }
        $step = $period['days'] > 92 ? 7 : 1;
        $buckets = [];
        for ($day = $period['from']; $day->lte($period['to']); $day = $day->addDays($step)) {
            $buckets[$day->toDateString()] = ['label' => $step === 1 ? $day->format('j M') : 'Week of '.$day->format('j M'), 'counts' => array_fill_keys(array_keys($series), 0)];
        }
        $keys = array_keys($buckets);
        $total = 0;
        foreach ($series as $channel => $times) {
            foreach ($times as $time) {
                $local = CarbonImmutable::parse($time, 'UTC')->setTimezone($tz)->startOfDay();
                $index = intdiv((int) round($period['from']->diffInDays($local)), $step);
                if (isset($keys[$index])) {
                    $buckets[$keys[$index]]['counts'][$channel]++;
                    $total++;
                }
            }
        }
        $max = max(1, ...array_values(array_map(fn ($b) => array_sum($b['counts']), $buckets)));

        return ['buckets' => $buckets, 'max' => $max, 'total' => $total, 'series' => array_keys($series), 'step' => $step];
    }

    /** "ends in 3 days" or "ended 2 days ago". */
    private static function ends(mixed $at): string
    {
        $at = CarbonImmutable::parse($at);

        return ($at->isPast() ? 'ended ' : 'ends ').$at->diffForHumans();
    }

    private function accountNames(Collection $names): string
    {
        $names = $names->filter()->values();

        return $names->count() > 2 ? $names->take(2)->join(', ').' +'.($names->count() - 2).' more' : $names->join(', ');
    }

    private function snippet(?string $text): string
    {
        $text = trim(preg_replace('/\s+/', ' ', (string) $text));

        return $text === '' ? 'Untitled post' : mb_strimwidth($text, 0, 80, '…');
    }
}
