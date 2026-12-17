<?php

namespace App\Services\Social;

use App\Models\SocialAnalyticsSnapshot;
use App\Models\SocialConnection;
use App\Models\SocialPostDestination;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Numbers for the analytics screens. Two kinds, always kept apart:
 *  - Dhanode's own records (posts published, failed, messages, leads): always available;
 *  - Meta's metrics (reach, views, likes ...): only when the account granted the insights permission and a sync ran.
 * A metric Meta did not return is shown as unavailable, never as zero.
 */
class SocialAnalyticsService
{
    private const IG_ACCOUNT = ['reach', 'views', 'accounts_engaged', 'total_interactions', 'likes', 'comments', 'shares', 'saves', 'replies'];

    private const IG_MEDIA = ['views', 'reach', 'likes', 'comments', 'shares', 'saved', 'total_interactions'];

    private const TH_ACCOUNT = ['views', 'likes', 'replies', 'reposts', 'quotes'];

    private const TH_MEDIA = ['views', 'likes', 'replies', 'reposts', 'quotes', 'shares'];

    /** Meta's documented minimum for follows_and_unfollows. */
    public const FOLLOW_CHANGES_MIN_FOLLOWERS = 100;

    public function __construct(private readonly MetaGraphClient $client, private readonly SocialOAuthService $oauth) {}

    public function insightsAvailable(SocialConnection $c): bool
    {
        return $c->provider === 'instagram'
            ? config('instagram.insights_enabled') && $c->hasScope('instagram_business_manage_insights')
            : config('threads.insights_enabled') && $c->hasScope('threads_manage_insights');
    }

    /** @return array{account: bool, media: int} */
    public function sync(SocialConnection $c): array
    {
        $result = ['account' => false, 'media' => 0];
        if (! $c->isUsable()) {
            return $result;
        }
        $this->oauth->healthCheck($c);
        $c->refresh();
        $today = now()->toDateString();
        $account = ['followers' => $c->followers_count];
        if ($this->insightsAvailable($c)) {
            $since = now()->subDay()->startOfDay()->timestamp;
            $until = now()->startOfDay()->timestamp;
            $metrics = $c->provider === 'instagram'
                ? $this->read($c, 'me/insights', ['metric' => implode(',', self::IG_ACCOUNT), 'period' => 'day', 'metric_type' => 'total_value', 'since' => $since, 'until' => $until])
                // followers_count is a current total that takes no dates, so it is read on its own.
                : $this->read($c, $c->provider_user_id.'/threads_insights', ['metric' => implode(',', self::TH_ACCOUNT), 'since' => $since, 'until' => $until])
                    + $this->read($c, $c->provider_user_id.'/threads_insights', ['metric' => 'followers_count']);
            $account = array_merge($account, $metrics);
            if (isset($metrics['followers_count'])) {
                $account['followers'] = $metrics['followers_count'];
                unset($account['followers_count']);
            }
            $result['account'] = true;
            $destinations = SocialPostDestination::where('connection_id', $c->id)->where('status', 'published')->whereNotNull('provider_post_id')
                ->where('published_at', '>=', now()->subDays(30))->latest('published_at')->limit(50)->get();
            foreach ($destinations as $d) {
                $media = rescue(fn () => $this->read($c, $d->provider_post_id.'/insights', ['metric' => implode(',', $c->provider === 'instagram'
                    ? ($d->format === 'story' ? ['reach', 'views', 'replies', 'shares'] : self::IG_MEDIA) : self::TH_MEDIA)]), null, false);
                if (is_array($media) && $media !== []) {
                    self::snapshot($c, 'media', $d->provider_post_id, $today)
                        ->forceFill(['business_id' => $c->business_id, 'destination_id' => $d->id, 'provider' => $c->provider, 'metrics' => $media, 'captured_at' => now()])->save();
                    $result['media']++;
                }
            }
        }
        self::snapshot($c, 'account', null, $today)
            ->forceFill(['business_id' => $c->business_id, 'provider' => $c->provider, 'metrics' => array_filter($account, fn ($v) => $v !== null), 'captured_at' => now()])->save();
        if (isset($account['followers']) && is_numeric($account['followers'])) {
            $c->forceFill(['followers_count' => (int) $account['followers']]);
            self::noteFollowers($c, ['followers' => (int) $account['followers']]);
        }
        if ($c->provider === 'instagram') {
            $this->recordFollowChanges($c);
        }
        $c->forceFill(['last_synced_at' => now()])->save();

        return $result;
    }

    /** @return array<string, mixed> */
    public function summary(int $businessId, string $provider, Carbon $from, Carbon $to, ?int $connectionId = null): array
    {
        $connections = SocialConnection::where('business_id', $businessId)->where('provider', $provider)->where('status', '!=', 'disconnected')
            ->when($connectionId, fn ($q) => $q->whereKey($connectionId))->get();
        $destinations = SocialPostDestination::where('business_id', $businessId)->where('provider', $provider)->when($connectionId, fn ($q) => $q->where('connection_id', $connectionId));
        $published = (clone $destinations)->where('status', 'published')->whereBetween('published_at', [$from, $to])->count();
        $failed = (clone $destinations)->whereIn('status', ['failed', 'verification_required'])->whereBetween('updated_at', [$from, $to])->count();
        $local = [
            'published' => $published, 'failed' => $failed,
            'scheduled' => (clone $destinations)->whereIn('status', ['scheduled', 'queued'])->count(),
            'success_rate' => $published + $failed > 0 ? round($published * 100 / ($published + $failed), 1) : null,
            'by_format' => (clone $destinations)->where('status', 'published')->whereBetween('published_at', [$from, $to])->groupBy('format')->selectRaw('format, count(*) as total')->pluck('total', 'format'),
        ];
        if ($provider === 'instagram') {
            $messages = DB::table('social_messages')->join('social_conversations', 'social_conversations.id', '=', 'social_messages.conversation_id')
                ->where('social_messages.business_id', $businessId)->whereBetween('social_messages.created_at', [$from, $to])
                ->when($connectionId, fn ($q) => $q->where('social_conversations.connection_id', $connectionId));
            $local['messages_in'] = (clone $messages)->where('direction', 'inbound')->count();
            $local['ai_replies'] = (clone $messages)->where('sender_type', 'ai')->count();
            $local['human_replies'] = (clone $messages)->where('sender_type', 'human')->count();
            $local['conversations_ai'] = DB::table('social_conversations')->where('business_id', $businessId)->whereBetween('last_message_at', [$from, $to])->where('handling_mode', 'ai')->count();
            $local['conversations_human'] = DB::table('social_conversations')->where('business_id', $businessId)->whereBetween('last_message_at', [$from, $to])->where('handling_mode', 'human')->count();
            $local['comments'] = DB::table('social_comments')->where('business_id', $businessId)->where('provider', 'instagram')->where('is_own', false)->whereBetween('created_at', [$from, $to])->count();
        } else {
            $local['replies_received'] = DB::table('social_comments')->where('business_id', $businessId)->where('provider', 'threads')->where('is_own', false)->whereBetween('created_at', [$from, $to])->count();
        }
        $sources = $provider === 'instagram' ? ['instagram_dm', 'instagram_comment', 'instagram_lead_ads', 'instagram_reel'] : ['threads_reply', 'threads_mention'];
        $leads = DB::table('leads')->join('lead_sources', 'lead_sources.id', '=', 'leads.source_id')->where('leads.business_id', $businessId)
            ->whereIn('lead_sources.code', $sources)->whereBetween('leads.created_at', [$from, $to])->whereNull('leads.deleted_at');
        $local['leads'] = (clone $leads)->count();
        $local['leads_by_source'] = (clone $leads)->groupBy('lead_sources.code')->selectRaw('lead_sources.code as code, count(*) as total')->pluck('total', 'code');
        $local['converted'] = (clone $leads)->whereNotNull('leads.converted_at')->count();
        $local['conversion_rate'] = $local['leads'] > 0 ? round($local['converted'] * 100 / $local['leads'], 1) : null;

        $available = $connections->contains(fn ($c) => $this->insightsAvailable($c));
        $account = SocialAnalyticsSnapshot::where('business_id', $businessId)->where('provider', $provider)->where('scope', 'account')
            ->whereIn('connection_id', $connections->pluck('id'))->whereDate('captured_on', '>=', $from->toDateString())->whereDate('captured_on', '<=', $to->toDateString())->orderBy('captured_on')->get();
        $metricNames = $provider === 'instagram' ? self::IG_ACCOUNT : self::TH_ACCOUNT;
        $totals = [];
        foreach ($metricNames as $name) {
            $values = $account->map(fn ($s) => $s->metrics[$name] ?? null)->filter(fn ($v) => is_numeric($v));
            $totals[$name] = $values->isEmpty() ? null : $values->sum();
        }
        $followers = $connections->sum(fn ($c) => (int) $c->followers_count);
        $trend = $account->groupBy(fn ($s) => $s->captured_on->toDateString())->map(fn ($day) => collect($metricNames)
            ->mapWithKeys(fn ($n) => [$n => $day->contains(fn ($s) => isset($s->metrics[$n])) ? $day->sum(fn ($s) => (float) ($s->metrics[$n] ?? 0)) : null])->all());
        $top = SocialAnalyticsSnapshot::with('destination.post')->where('business_id', $businessId)->where('provider', $provider)->where('scope', 'media')
            ->whereIn('connection_id', $connections->pluck('id'))->whereDate('captured_on', '>=', $from->toDateString())->whereDate('captured_on', '<=', $to->toDateString())
            ->orderByDesc('captured_on')->get()->unique('provider_media_id')
            ->sortByDesc(fn ($s) => (float) ($s->metrics['views'] ?? $s->metrics['reach'] ?? 0))->take(10)
            ->map(fn ($s) => ['provider_media_id' => $s->provider_media_id, 'format' => $s->destination?->format, 'permalink' => $s->destination?->permalink,
                'caption' => Str::limit((string) ($s->destination?->caption ?? $s->destination?->post?->caption), 120), 'metrics' => $s->metrics])->values();

        return [
            'range' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'local' => $local,
            'provider_metrics' => [
                'available' => $available,
                'reason' => $available ? null : 'Meta metrics need the insights permission ('.($provider === 'instagram' ? 'instagram_business_manage_insights' : 'threads_manage_insights').'), approved for this app and granted when connecting.',
                'followers' => $connections->isEmpty() || $connections->every(fn ($c) => $c->followers_count === null) ? null : $followers,
                'totals' => $totals, 'trend' => $trend, 'top_posts' => $top,
                'last_synced_at' => $connections->max('last_synced_at')?->toIso8601String(),
            ],
            'followers_growth' => $this->followers($connections, $provider, $from, $to),
            'ads' => $provider === 'instagram' ? $this->ads($businessId, $from, $to) : null,
        ];
    }

    // ---- followers --------------------------------------------------------------------------------------

    /**
     * Today's follower count of one account, read from Meta, plus Instagram's new follows and unfollows.
     *  - Instagram: the count is a profile field (instagram_business_basic), so it is read for every account;
     *  - Threads: the count is only in the insights edge (threads_manage_insights);
     *  - new follows and unfollows: Instagram's follows_and_unfollows metric, insights permission and 100+ followers.
     *
     * @return array{followers: ?int, days: int}
     */
    public function recordFollowers(SocialConnection $c): array
    {
        $result = ['followers' => null, 'days' => 0];
        if (! $c->isUsable()) {
            return $result;
        }
        if ($c->provider === 'instagram') {
            $this->oauth->healthCheck($c);
            $c->refresh();
        } elseif ($this->insightsAvailable($c)) {
            $count = $this->read($c, $c->provider_user_id.'/threads_insights', ['metric' => 'followers_count'])['followers_count'] ?? null;
            if (is_numeric($count)) {
                $c->forceFill(['followers_count' => (int) $count])->save();
            }
        }
        if ($c->followers_count !== null) {
            self::noteFollowers($c, ['followers' => (int) $c->followers_count]);
            $result['followers'] = (int) $c->followers_count;
        }
        if ($c->provider === 'instagram') {
            $result['days'] = $this->recordFollowChanges($c);
        }

        return $result;
    }

    /** The stored numbers of one account, kind and day, or a new row for them. Dates are compared as dates on every database. */
    private static function snapshot(SocialConnection $c, string $scope, ?string $mediaId, string $date): SocialAnalyticsSnapshot
    {
        return SocialAnalyticsSnapshot::where('connection_id', $c->id)->where('scope', $scope)
            ->when($mediaId === null, fn ($q) => $q->whereNull('provider_media_id'), fn ($q) => $q->where('provider_media_id', $mediaId))
            ->whereDate('captured_on', $date)->first()
            ?? (new SocialAnalyticsSnapshot)->forceFill(['connection_id' => $c->id, 'scope' => $scope, 'provider_media_id' => $mediaId, 'captured_on' => $date]);
    }

    /** Keeps follower numbers for one account and day; numbers already stored for that day are kept unless replaced. */
    public static function noteFollowers(SocialConnection $c, array $metrics, ?string $date = null): void
    {
        $snapshot = self::snapshot($c, 'followers', null, $date ?? now()->toDateString());
        $snapshot->forceFill(['business_id' => $c->business_id, 'provider' => $c->provider,
            'metrics' => array_merge((array) $snapshot->metrics, $metrics), 'captured_at' => now()])->save();
    }

    /**
     * Instagram's new follows and unfollows per day. Meta may correct the last two days, so the last 3 days are read again
     * each time; the first time, the last 30 days are read. Stops at the first refusal (for example under 100 followers).
     */
    private function recordFollowChanges(SocialConnection $c): int
    {
        if (! $this->insightsAvailable($c) || (int) $c->followers_count < self::FOLLOW_CHANGES_MIN_FOLLOWERS) {
            return 0;
        }
        $known = SocialAnalyticsSnapshot::where('connection_id', $c->id)->where('scope', 'followers')->get()
            ->contains(fn ($s) => array_key_exists('follows', (array) $s->metrics));
        $stored = 0;
        for ($back = $known ? 3 : 30; $back >= 1; $back--) {
            $day = now()->subDays($back)->startOfDay();
            try {
                $changes = $this->followChangesOn($c, $day);
            } catch (SocialApiException) {
                break;
            }
            if ($changes !== null) {
                self::noteFollowers($c, $changes, $day->toDateString());
                $stored++;
            }
        }

        return $stored;
    }

    /** @return array{follows: ?int, unfollows: ?int}|null null when Meta returned no numbers for the day */
    private function followChangesOn(SocialConnection $c, Carbon $day): ?array
    {
        $rows = (array) $this->client->send('instagram', fn () => $this->client->request($c->access_token)->get($this->client->url('instagram', 'me/insights'), [
            'metric' => 'follows_and_unfollows', 'period' => 'day', 'metric_type' => 'total_value', 'breakdown' => 'follow_type',
            'since' => $day->timestamp, 'until' => $day->copy()->addDay()->timestamp,
        ]), action: 'reading follower changes')->json('data', []);
        foreach ($rows as $row) {
            if (($row['name'] ?? '') !== 'follows_and_unfollows' || ! is_numeric(data_get($row, 'total_value.value'))) {
                continue;
            }
            $parts = [];
            foreach ((array) data_get($row, 'total_value.breakdowns.0.results', []) as $part) {
                if (is_numeric($part['value'] ?? null)) {
                    $parts[strtoupper((string) data_get($part, 'dimension_values.0'))] = (int) $part['value'];
                }
            }
            // FOLLOWER = accounts that followed, NON_FOLLOWER = accounts that unfollowed or left Instagram. A type Meta left out
            // counts as 0 only when the parts add up to Meta's total; otherwise it stays unknown.
            $complete = array_sum($parts) === (int) data_get($row, 'total_value.value');

            return ['follows' => $parts['FOLLOWER'] ?? ($complete ? 0 : null), 'unfollows' => $parts['NON_FOLLOWER'] ?? ($complete ? 0 : null)];
        }

        return null;
    }

    /**
     * Follower growth for the chosen accounts and dates, only from counts Meta gave Dhanode. A day without a reading keeps
     * the last known count; days before an account's first reading stay empty, and the total only covers days where every
     * account has a count.
     *
     * @param  Collection<int, SocialConnection>  $connections
     */
    public function followers(Collection $connections, string $provider, Carbon $from, Carbon $to): array
    {
        $dates = [];
        for ($day = $from->copy()->startOfDay(); $day->lte($to) && count($dates) < 400; $day->addDay()) {
            $dates[] = $day->toDateString();
        }
        $snapshots = SocialAnalyticsSnapshot::where('scope', 'followers')->whereIn('connection_id', $connections->pluck('id'))
            ->whereDate('captured_on', '<=', $to->toDateString())->orderBy('captured_on')->get()->groupBy('connection_id');
        $accounts = [];
        $perAccount = [];
        foreach ($connections as $c) {
            $rows = $snapshots->get($c->id, collect());
            $byDay = $rows->keyBy(fn ($s) => $s->captured_on->toDateString());
            $last = $rows->filter(fn ($s) => $s->captured_on->toDateString() < $dates[0] && isset($s->metrics['followers']))->last()?->metrics['followers'];
            // A change needs two real readings; a count carried over from before the dates counts as one.
            $readings = $last === null ? 0 : 1;
            $series = [];
            foreach ($dates as $date) {
                $m = (array) ($byDay->get($date)?->metrics ?? []);
                if (isset($m['followers']) && is_numeric($m['followers'])) {
                    $last = (int) $m['followers'];
                    $readings++;
                }
                $series[$date] = ['followers' => $last === null ? null : (int) $last, 'follows' => $m['follows'] ?? null, 'unfollows' => $m['unfollows'] ?? null];
            }
            $perAccount[$c->id] = $series;
            $counts = array_values(array_filter(array_column($series, 'followers'), fn ($v) => $v !== null));
            $start = $counts[0] ?? null;
            $end = $counts ? end($counts) : null;
            $follows = array_filter(array_column($series, 'follows'), fn ($v) => $v !== null);
            $unfollows = array_filter(array_column($series, 'unfollows'), fn ($v) => $v !== null);
            $first = $rows->first(fn ($s) => isset($s->metrics['followers']))?->captured_on?->toDateString();
            $accounts[] = [
                'id' => $c->public_id, 'username' => $c->username, 'current' => $c->followers_count,
                'start' => $start, 'end' => $end, 'change' => $readings >= 2 ? $end - $start : null,
                'change_percent' => $readings >= 2 && $start ? round(($end - $start) * 100 / $start, 1) : null,
                'follows' => $follows ? array_sum($follows) : null, 'unfollows' => $unfollows ? array_sum($unfollows) : null,
                'counted_since' => $first,
                'note' => $this->followerNote($c, $first),
            ];
        }
        $total = [];
        foreach ($dates as $date) {
            $day = array_map(fn ($series) => $series[$date], $perAccount);
            $counts = array_column($day, 'followers');
            $follows = array_filter(array_column($day, 'follows'), fn ($v) => $v !== null);
            $unfollows = array_filter(array_column($day, 'unfollows'), fn ($v) => $v !== null);
            $total[] = ['date' => $date, 'followers' => $counts && ! in_array(null, $counts, true) ? array_sum($counts) : null,
                'follows' => $follows ? array_sum($follows) : null, 'unfollows' => $unfollows ? array_sum($unfollows) : null];
        }
        $counts = array_values(array_filter(array_column($total, 'followers'), fn ($v) => $v !== null));
        $start = $counts[0] ?? null;
        $end = $counts ? end($counts) : null;
        $follows = array_filter(array_column($total, 'follows'), fn ($v) => $v !== null);
        $unfollows = array_filter(array_column($total, 'unfollows'), fn ($v) => $v !== null);
        $available = collect($accounts)->contains(fn ($a) => $a['counted_since'] !== null);
        // The total changes only when every account's change is known (otherwise part of it would be missing).
        $totalChange = $accounts && collect($accounts)->every(fn ($a) => $a['change'] !== null) && $start !== null ? (int) collect($accounts)->sum('change') : null;
        $insights = $connections->contains(fn ($c) => $this->insightsAvailable($c));

        return [
            'available' => $available,
            'reason' => $available ? null : ($connections->isEmpty() ? 'Connect an account first.'
                : ($provider === 'threads' && ! $insights
                    ? 'Threads gives the follower count only with the insights permission (threads_manage_insights), approved for this app and granted when connecting.'
                    : 'No follower count has been read yet. It is read when an account connects, once a day, and with Sync now.')),
            'follow_changes' => $provider === 'instagram' ? [
                'available' => $follows !== [] || $unfollows !== [],
                'reason' => $follows !== [] || $unfollows !== [] ? null : (! $insights
                    ? 'New follows and unfollows need the insights permission (instagram_business_manage_insights), approved for this app and granted when connecting.'
                    : 'Instagram gives new follows and unfollows only for accounts with '.self::FOLLOW_CHANGES_MIN_FOLLOWERS.' or more followers, after a sync.'),
            ] : null,
            'total' => ['start' => $start, 'end' => $end, 'change' => $totalChange,
                'change_percent' => $totalChange !== null && $start ? round($totalChange * 100 / $start, 1) : null,
                'follows' => $follows ? array_sum($follows) : null, 'unfollows' => $unfollows ? array_sum($unfollows) : null],
            'series' => $total,
            'accounts' => $accounts,
        ];
    }

    private function followerNote(SocialConnection $c, ?string $first): ?string
    {
        if ($first === null) {
            return $c->provider === 'threads' && ! $this->insightsAvailable($c) ? 'Needs the Threads insights permission.' : 'No count read yet.';
        }

        return 'Counted by Dhanode since '.Carbon::parse($first)->toFormattedDateString().'. Meta does not give older follower counts.';
    }

    /** CSV of the daily follower numbers per account; empty cells where Meta gave no number. */
    public function followersCsv(Collection $connections, string $provider, Carbon $from, Carbon $to): string
    {
        $snapshots = SocialAnalyticsSnapshot::where('scope', 'followers')->whereIn('connection_id', $connections->pluck('id'))
            ->whereDate('captured_on', '>=', $from->toDateString())->whereDate('captured_on', '<=', $to->toDateString())->orderBy('captured_on')->get();
        $names = $connections->keyBy('id')->map(fn ($c) => '@'.($c->username ?? $c->public_id));
        $out = fopen('php://temp', 'r+');
        fputcsv($out, $provider === 'instagram' ? ['Date', 'Account', 'Followers', 'New follows', 'Unfollows'] : ['Date', 'Account', 'Followers']);
        foreach ($snapshots as $s) {
            $m = (array) $s->metrics;
            $row = [$s->captured_on->toDateString(), $names[$s->connection_id] ?? '', $m['followers'] ?? ''];
            fputcsv($out, $provider === 'instagram' ? array_merge($row, [$m['follows'] ?? '', $m['unfollows'] ?? '']) : $row);
        }
        rewind($out);

        return (string) stream_get_contents($out);
    }

    /** Ad spend and cost per lead, only from Meta Ads insights already stored by the Meta Ads module. */
    private function ads(int $businessId, Carbon $from, Carbon $to): array
    {
        if (! Schema::hasTable('ad_insights_daily') || ! Schema::hasColumn('ad_insights_daily', 'spend_minor')) {
            return ['available' => false, 'reason' => 'Meta Ads spend is not synced into Dhanode yet.'];
        }
        $rows = DB::table('ad_insights_daily')->where('business_id', $businessId)->whereBetween('insight_date', [$from->toDateString(), $to->toDateString()]);
        if (! (clone $rows)->exists()) {
            return ['available' => false, 'reason' => 'No Meta Ads spend has been synced for these dates.'];
        }
        // Spend is only added up within one currency; rows without one use the business currency.
        $fallback = (string) (DB::table('businesses')->where('id', $businessId)->value('currency_code') ?: 'INR');
        $currencies = (clone $rows)->distinct()->pluck('currency')->map(fn ($c) => strtoupper((string) ($c ?: $fallback)))->unique()->values();
        if ($currencies->count() > 1) {
            return ['available' => false, 'reason' => 'Ad spend for these dates is in more than one currency ('.$currencies->implode(', ').'). See Meta Ads for each account.'];
        }
        $spend = (int) (clone $rows)->sum('spend_minor');
        $leads = Schema::hasColumn('ad_insights_daily', 'leads') ? (int) (clone $rows)->sum('leads') : null;

        return ['available' => true, 'currency' => $currencies->first() ?? $fallback, 'spend_minor' => $spend, 'leads' => $leads, 'cost_per_lead_minor' => $leads ? intdiv($spend, $leads) : null];
    }

    /** CSV of the per-post numbers in the range; Meta metrics stay empty when unavailable. */
    public function csv(int $businessId, string $provider, Carbon $from, Carbon $to): string
    {
        $rows = SocialPostDestination::with(['post', 'connection'])->where('business_id', $businessId)->where('provider', $provider)
            ->whereIn('status', ['published', 'failed', 'verification_required'])->whereBetween('updated_at', [$from, $to])->orderBy('published_at')->get();
        $snapshots = SocialAnalyticsSnapshot::where('business_id', $businessId)->where('scope', 'media')->whereIn('destination_id', $rows->pluck('id'))
            ->orderByDesc('captured_on')->get()->unique('destination_id')->keyBy('destination_id');
        $metrics = $provider === 'instagram' ? self::IG_MEDIA : self::TH_MEDIA;
        $out = fopen('php://temp', 'r+');
        fputcsv($out, array_merge(['Published at', 'Account', 'Format', 'Status', 'Caption', 'Link', 'Meta metrics synced on'], $metrics));
        foreach ($rows as $d) {
            $snapshot = $snapshots->get($d->id);
            $caption = (string) ($d->caption ?? $d->post?->caption);
            fputcsv($out, array_merge([
                $d->published_at?->toIso8601String(), '@'.($d->connection?->username ?? ''), $d->format, $d->status,
                preg_match('/^[=+\-@\t\r]/', $caption) ? "'".$caption : $caption, (string) $d->permalink, $snapshot?->captured_on?->toDateString(),
            ], array_map(fn ($m) => $snapshot && isset($snapshot->metrics[$m]) ? $snapshot->metrics[$m] : '', $metrics)));
        }
        rewind($out);

        return (string) stream_get_contents($out);
    }

    /** Reads an insights edge into name => number; metrics Meta did not return are left out. */
    private function read(SocialConnection $c, string $path, array $query): array
    {
        $data = (array) $this->client->send($c->provider, fn () => $this->client->request($c->access_token)->get($this->client->url($c->provider, $path), $query), action: 'reading insights')->json('data', []);
        $out = [];
        foreach ($data as $row) {
            $name = (string) ($row['name'] ?? '');
            if ($name === '') {
                continue;
            }
            $value = data_get($row, 'total_value.value');
            if ($value === null && is_array($row['values'] ?? null)) {
                $numbers = array_filter(array_map(fn ($v) => $v['value'] ?? null, $row['values']), 'is_numeric');
                $value = $numbers ? array_sum($numbers) : null;
            }
            if (is_numeric($value)) {
                $out[$name] = $value + 0;
            }
        }

        return $out;
    }
}
