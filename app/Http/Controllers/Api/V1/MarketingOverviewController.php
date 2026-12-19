<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Auth\RbacService;
use App\Services\Marketing\MarketingOverview;
use App\Services\Social\SocialPostService;
use App\Support\ApiResponse;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The website's Marketing overview for the mobile app: the same numbers from the same service, for the same
 * people. Open to a role that can open at least one marketing channel; a channel the role cannot open is left
 * out, exactly as on the website. Read-only.
 */
class MarketingOverviewController extends Controller
{
    public function __invoke(Request $request, MarketingOverview $overview): JsonResponse
    {
        $businessId = (int) $request->attributes->get('business')->id;
        $permissions = $request->attributes->get('business_permissions', []);
        if (! in_array(true, $overview->channels($permissions), true)) {
            return ApiResponse::error('Your assigned role does not allow this action.', 'ROLE_PERMISSION_DENIED', 403);
        }

        // Same date handling as the website: anything unknown or broken falls back to the last 30 days.
        $text = fn (string $key) => is_string($value = $request->query($key)) ? $value : null;
        $tz = SocialPostService::timezone($businessId);
        $period = MarketingOverview::period($text('range'), $text('from'), $text('to'), $tz);
        $data = $overview->build($businessId, $permissions, $period, $tz);
        $today = CarbonImmutable::now($tz);
        $canCreateAds = app(RbacService::class)->allows($permissions, 'meta.create');

        return ApiResponse::success([
            'period' => [
                'key' => $period['key'], 'from' => $period['from']->toDateString(), 'to' => $period['to']->toDateString(),
                'days' => $period['days'], 'label' => $period['label'],
            ],
            'timezone' => $tz,
            'today' => $today->toDateString(),
            'ranges' => MarketingOverview::RANGES,
            'max_days' => MarketingOverview::MAX_DAYS,
            'can' => $data['can'] + ['meta_create' => $data['can']['meta'] && $canCreateAds],
            'totals' => $data['totals'],
            'channels' => array_map(fn (array $c) => [
                'key' => $c['key'], 'pf' => $c['pf'], 'name' => $c['name'], 'state' => $c['state'], 'sub' => $c['sub'],
                // Label and number pairs in the website's order ("Published", "Scheduled", "Followers"...).
                'stats' => array_map(fn ($label, $value) => ['label' => $label, 'value' => (int) $value], array_keys($c['stats']), array_values($c['stats'])),
                'attention' => $c['attention'],
                'target' => $this->target($c['href']), 'href' => $c['href'],
            ], $data['channels']),
            'chart' => $data['chart'] === null ? null : [
                'step' => $data['chart']['step'], 'max' => $data['chart']['max'], 'total' => $data['chart']['total'],
                'series' => $data['chart']['series'],
                'buckets' => array_map(fn ($date, $b) => ['date' => $date, 'label' => $b['label'], 'counts' => $b['counts']],
                    array_keys($data['chart']['buckets']), array_values($data['chart']['buckets'])),
            ],
            'upcoming' => array_map(fn (array $u) => [
                'at' => $u['at']->toIso8601String(),
                // Written in the business time zone, as the website writes it.
                'when' => ($u['at']->isSameDay($today) ? 'Today' : ($u['at']->isSameDay($today->addDay()) ? 'Tomorrow' : $u['at']->format('D j M'))).', '.$u['at']->format('g:i A'),
                'pf' => $u['pf'], 'channel' => $u['channel'], 'title' => $u['title'],
                'target' => $this->target($u['href']), 'href' => $u['href'],
            ], $data['upcoming']),
            'attention' => array_map(fn (array $a) => [
                'tone' => $a['tone'], 'pf' => $a['pf'], 'text' => $a['text'], 'action' => $a['action'],
                'target' => $this->target($a['href']), 'href' => $a['href'],
            ], $data['attention']),
            'ads' => $data['ads'],
        ]);
    }

    /**
     * Where a link on the website page goes, as a name the app can open on its own screen. The app opens the
     * website address only for a name it does not know.
     */
    private function target(string $href): ?string
    {
        $targets = [
            route('admin.social', ['tab' => 'accounts']) => 'social.accounts',
            route('admin.social', ['tab' => 'history']) => 'social.posts',
            route('admin.social', ['tab' => 'calendar']) => 'social.calendar',
            route('admin.instagram') => 'instagram',
            route('admin.threads') => 'threads',
            route('admin.linkedin') => 'linkedin',
            route('admin.youtube.index') => 'youtube',
            route('admin.meta-ads.social-accounts') => 'meta.accounts',
            route('admin.meta-ads.ad-lead-events') => 'meta.leads',
            route('admin.meta-ads.campaign-list') => 'meta.campaigns',
        ];

        return $targets[$href] ?? null;
    }
}
