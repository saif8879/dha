<?php

namespace App\Services\LinkedIn;

use App\Models\LinkedInConnection;
use App\Models\LinkedInPost;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Two kinds of numbers, never mixed:
 *  - local: what Dhanode itself did (published, failed, scheduled);
 *  - linkedin: engagement numbers LinkedIn returned through an approved analytics API.
 * A LinkedIn number that was never returned stays null ("not available"), never 0.
 */
class LinkedInAnalyticsService
{
    public const MEMBER_METRICS = ['IMPRESSION' => 'impressions', 'MEMBERS_REACHED' => 'members_reached', 'REACTION' => 'reactions', 'COMMENT' => 'comments', 'RESHARE' => 'reshares'];

    public const ORG_METRICS = ['impressionCount' => 'impressions', 'uniqueImpressionsCount' => 'members_reached', 'likeCount' => 'reactions', 'commentCount' => 'comments', 'shareCount' => 'reshares', 'clickCount' => 'clicks'];

    public function __construct(private readonly LinkedInClient $client, private readonly LinkedInOAuthService $oauth, private readonly LinkedInEntitlements $entitlements) {}

    /** Which LinkedIn numbers this business can get, and why not when it cannot. */
    public function availability(int $businessId): array
    {
        $plan = $this->entitlements->for($businessId);
        $connections = LinkedInConnection::where('business_id', $businessId)->where('status', 'connected')->get();
        $member = $connections->contains(fn ($c) => $c->hasScope('r_member_postAnalytics'));
        $organization = $connections->contains(fn ($c) => $c->hasScope('rw_organization_admin'));
        $reason = match (true) {
            ! config('linkedin.analytics_enabled') => 'LinkedIn analytics needs LinkedIn approval for the analytics products. Until then only Dhanode publishing numbers are shown.',
            ! $plan['analytics'] => 'LinkedIn analytics is not part of your plan.',
            ! $member && ! $organization => 'Reconnect LinkedIn and allow analytics access to see LinkedIn numbers.',
            default => null,
        };

        return ['available' => $reason === null, 'member_posts' => $reason === null && $member, 'company_pages' => $reason === null && $organization,
            'followers' => false, 'followers_reason' => 'Follower growth needs the LinkedIn Community Management organization statistics product and is not connected yet.', 'reason' => $reason,
            'last_synced_at' => Cache::get('linkedin:analytics:synced:'.$businessId)];
    }

    /** Fetches LinkedIn numbers for posts published in the last 90 days. */
    public function sync(int $businessId): int
    {
        if (! $this->availability($businessId)['available']) {
            return 0;
        }
        $stored = 0;
        $posts = LinkedInPost::with('destination.connection')->where('business_id', $businessId)->where('status', 'published')
            ->whereNotNull('linkedin_post_urn')->where('published_at', '>=', now()->subDays(90))->get();
        foreach ($posts->groupBy(fn ($p) => $p->destination?->connection_id) as $group) {
            $connection = $group->first()->destination?->connection;
            if (! $connection || $connection->status !== 'connected') {
                continue;
            }
            try {
                $connection = $this->oauth->ensureFreshToken($connection);
                foreach ($group->groupBy(fn ($p) => $p->destination->urn) as $urn => $destinationPosts) {
                    $stored += str_starts_with($urn, 'urn:li:organization:')
                        ? ($connection->hasScope('rw_organization_admin') ? $this->syncOrganization($connection, $urn, $destinationPosts->all()) : 0)
                        : ($connection->hasScope('r_member_postAnalytics') ? $this->syncMember($connection, $destinationPosts->all()) : 0);
                }
            } catch (LinkedInApiException $e) {
                report($e);
            }
        }
        Cache::put('linkedin:analytics:synced:'.$businessId, now()->toIso8601String(), now()->addDays(30));

        return $stored;
    }

    private function syncMember(LinkedInConnection $connection, array $posts): int
    {
        $stored = 0;
        foreach ($posts as $post) {
            $kind = str_starts_with($post->linkedin_post_urn, 'urn:li:ugcPost:') ? 'ugc' : 'share';
            foreach (self::MEMBER_METRICS as $type => $metric) {
                // Rest.li query syntax: the parentheses and the encoded URN must reach LinkedIn exactly like this.
                $url = $this->client->url('/rest/memberCreatorPostAnalytics').'?q=entity&entity=('.$kind.':'.rawurlencode($post->linkedin_post_urn).')&queryType='.$type.'&aggregation=TOTAL';
                $elements = $this->client->send(fn () => $this->client->rest($connection->access_token)->get($url), action: 'reading LinkedIn analytics')->json('elements', []);
                if (isset($elements[0]['count']) && is_numeric($elements[0]['count'])) {
                    $this->store($post, $metric, (int) $elements[0]['count'], 'memberCreatorPostAnalytics');
                    $stored++;
                }
            }
        }

        return $stored;
    }

    private function syncOrganization(LinkedInConnection $connection, string $organization, array $posts): int
    {
        $stored = 0;
        foreach (array_chunk($posts, 20) as $chunk) {
            $shares = collect($chunk)->filter(fn ($p) => str_starts_with($p->linkedin_post_urn, 'urn:li:share:'))->map(fn ($p) => rawurlencode($p->linkedin_post_urn))->implode(',');
            $ugc = collect($chunk)->filter(fn ($p) => str_starts_with($p->linkedin_post_urn, 'urn:li:ugcPost:'))->map(fn ($p) => rawurlencode($p->linkedin_post_urn))->implode(',');
            $url = $this->client->url('/rest/organizationalEntityShareStatistics').'?q=organizationalEntity&organizationalEntity='.rawurlencode($organization)
                .($shares ? '&shares=List('.$shares.')' : '').($ugc ? '&ugcPosts=List('.$ugc.')' : '');
            $elements = $this->client->send(fn () => $this->client->rest($connection->access_token)->get($url), action: 'reading LinkedIn analytics')->json('elements', []);
            $byUrn = collect($chunk)->keyBy('linkedin_post_urn');
            foreach ($elements as $element) {
                $post = $byUrn->get($element['share'] ?? $element['ugcPost'] ?? '');
                if (! $post) {
                    continue;
                }
                foreach (self::ORG_METRICS as $field => $metric) {
                    if (isset($element['totalShareStatistics'][$field]) && is_numeric($element['totalShareStatistics'][$field])) {
                        $this->store($post, $metric, (int) $element['totalShareStatistics'][$field], 'organizationalEntityShareStatistics');
                        $stored++;
                    }
                }
            }
        }

        return $stored;
    }

    private function store(LinkedInPost $post, string $metric, int $value, string $source): void
    {
        DB::table('linkedin_analytics_snapshots')->updateOrInsert(['post_id' => $post->id, 'metric' => $metric],
            ['business_id' => $post->business_id, 'value' => max(0, $value), 'source' => $source, 'captured_at' => now(), 'updated_at' => now(), 'created_at' => now()]);
    }

    /** @return array{0: Carbon, 1: Carbon} Range for a named period in the business time zone, in the app time zone used for saved dates. */
    public static function range(string $period, ?string $from, ?string $to, string $timezone): array
    {
        $now = now($timezone);

        return match ($period) {
            'today' => [$now->copy()->startOfDay()->setTimezone(config('app.timezone')), $now->copy()->endOfDay()->setTimezone(config('app.timezone'))],
            '7d' => [$now->copy()->subDays(6)->startOfDay()->setTimezone(config('app.timezone')), $now->copy()->endOfDay()->setTimezone(config('app.timezone'))],
            '90d' => [$now->copy()->subDays(89)->startOfDay()->setTimezone(config('app.timezone')), $now->copy()->endOfDay()->setTimezone(config('app.timezone'))],
            'custom' => [Carbon::parse($from ?: $now->copy()->subDays(29)->toDateString(), $timezone)->startOfDay()->setTimezone(config('app.timezone')), Carbon::parse($to ?: $now->toDateString(), $timezone)->endOfDay()->setTimezone(config('app.timezone'))],
            default => [$now->copy()->subDays(29)->startOfDay()->setTimezone(config('app.timezone')), $now->copy()->endOfDay()->setTimezone(config('app.timezone'))],
        };
    }

    public function summary(int $businessId, Carbon $from, Carbon $to, string $timezone): array
    {
        $posts = LinkedInPost::where('business_id', $businessId);
        $inRange = fn ($q) => $q->where(fn ($w) => $w->whereBetween('published_at', [$from, $to])->orWhere(fn ($u) => $u->whereNull('published_at')->whereBetween('updated_at', [$from, $to])));
        $published = (clone $posts)->where('status', 'published')->whereBetween('published_at', [$from, $to])->count();
        $failed = (clone $posts)->where('status', 'failed')->tap($inRange)->count();
        $local = [
            'published' => $published, 'failed' => $failed,
            'verification_required' => (clone $posts)->where('status', 'verification_required')->count(),
            'scheduled' => (clone $posts)->whereIn('status', ['scheduled', 'in_queue', 'queued'])->count(),
            'drafts' => (clone $posts)->where('status', 'draft')->count(),
            'success_rate' => $published + $failed > 0 ? round($published * 100 / ($published + $failed), 1) : null,
        ];
        $availability = $this->availability($businessId);
        $ids = (clone $posts)->where('status', 'published')->whereBetween('published_at', [$from, $to])->pluck('id');
        $snapshots = DB::table('linkedin_analytics_snapshots')->whereIn('post_id', $ids)->get(['post_id', 'metric', 'value']);
        $totals = null;
        $best = [];
        $hours = [];
        if ($snapshots->isNotEmpty()) {
            $totals = collect(['impressions', 'members_reached', 'reactions', 'comments', 'reshares', 'clicks'])
                ->mapWithKeys(fn ($m) => [$m => $snapshots->where('metric', $m)->isEmpty() ? null : (int) $snapshots->where('metric', $m)->sum('value')])->all();
            $engagement = fn ($rows) => (int) $rows->whereIn('metric', ['reactions', 'comments', 'reshares', 'clicks'])->sum('value');
            $impressions = (int) ($totals['impressions'] ?? 0);
            $totals['engagement_rate'] = $impressions > 0 ? round($engagement($snapshots) * 100 / $impressions, 2) : null;
            $byPost = $snapshots->groupBy('post_id');
            $postRows = LinkedInPost::whereIn('id', $byPost->keys())->get(['id', 'public_id', 'title', 'commentary', 'published_at', 'linkedin_post_url']);
            $best = $postRows->map(fn ($p) => ['id' => $p->public_id, 'title' => $p->title ?: mb_substr($p->commentary, 0, 80), 'url' => $p->linkedin_post_url,
                'published_at' => $p->published_at?->toIso8601String(), 'engagement' => $engagement($byPost[$p->id]),
                'impressions' => ($i = $byPost[$p->id]->firstWhere('metric', 'impressions')) ? (int) $i->value : null])
                ->sortByDesc('engagement')->take(5)->values()->all();
            foreach ($postRows as $p) {
                $hour = (int) $p->published_at->copy()->setTimezone($timezone)->format('G');
                $hours[$hour][] = $engagement($byPost[$p->id]);
            }
        }
        $bestHour = $hours ? collect($hours)->map(fn ($v) => array_sum($v) / count($v))->sortDesc()->keys()->first() : null;
        $counts = (clone $posts)->where('status', 'published')->whereBetween('published_at', [$from, $to])->get(['published_at'])
            ->groupBy(fn ($p) => $p->published_at->copy()->setTimezone($timezone)->toDateString())->map->count();
        // Every day of the period is listed, so a quiet day shows as 0 posts rather than being left out.
        $trend = [];
        $last = $to->copy()->setTimezone($timezone)->toDateString();
        for ($day = $from->copy()->setTimezone($timezone)->startOfDay(); $day->toDateString() <= $last && count($trend) < 400; $day->addDay()) {
            $trend[$day->toDateString()] = (int) ($counts[$day->toDateString()] ?? 0);
        }

        return [
            'range' => ['from' => $from->toIso8601String(), 'to' => $to->toIso8601String(), 'timezone' => $timezone],
            'local' => $local, 'local_trend' => $trend,
            'linkedin' => ['availability' => $availability, 'totals' => $totals, 'best_posts' => $best,
                'best_hour' => $bestHour === null ? null : ['hour' => $bestHour, 'label' => sprintf('%02d:00 - %02d:00', $bestHour, ($bestHour + 1) % 24), 'based_on_posts' => count($hours, COUNT_RECURSIVE) - count($hours)],
                'followers' => null],
        ];
    }

    /** CSV rows: Dhanode data and, separately labelled, LinkedIn numbers (empty when not available). */
    public function csv(int $businessId, Carbon $from, Carbon $to, string $timezone): string
    {
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['Post ID', 'Title', 'Destination', 'Status', 'Published at ('.$timezone.')', 'LinkedIn URL', 'LinkedIn impressions', 'LinkedIn reactions', 'LinkedIn comments', 'LinkedIn reshares', 'LinkedIn clicks']);
        LinkedInPost::with('destination')->where('business_id', $businessId)->whereBetween('updated_at', [$from, $to])->orderBy('id')->chunk(200, function ($posts) use ($handle, $timezone) {
            $metrics = DB::table('linkedin_analytics_snapshots')->whereIn('post_id', $posts->pluck('id'))->get()->groupBy('post_id');
            foreach ($posts as $p) {
                $m = fn ($name) => ($row = ($metrics[$p->id] ?? collect())->firstWhere('metric', $name)) ? (int) $row->value : '';
                fputcsv($handle, array_map([\App\Support\CsvSafe::class, 'cell'], [$p->public_id, $p->title ?: mb_substr($p->commentary, 0, 80), $p->destination?->name, $p->status,
                    $p->published_at?->copy()->setTimezone($timezone)->format('Y-m-d H:i'), $p->linkedin_post_url, $m('impressions'), $m('reactions'), $m('comments'), $m('reshares'), $m('clicks')]));
            }
        });
        rewind($handle);

        return (string) stream_get_contents($handle);
    }
}
