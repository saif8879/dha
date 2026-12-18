<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Http\Controllers\Controller;
use App\Services\Auth\WebTenantAccessService;
use App\Services\Marketing\MarketingOverview;
use App\Services\Social\SocialPostService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Marketing overview: every connected channel, upcoming content and what needs attention, on one page. */
class MarketingOverviewController extends Controller
{
    public function __invoke(Request $request, MarketingOverview $overview, WebTenantAccessService $access): View
    {
        $businessId = (int) session('active_business_id');
        abort_unless($businessId, 403, 'Select a business first.');
        $permissions = $access->context($request->user())->permissions;
        // Open to anyone whose role can open at least one marketing channel; each channel is still checked on its own.
        abort_unless(in_array(true, $overview->channels($permissions), true), 403);

        $text = fn (string $key) => is_string($value = $request->query($key)) ? $value : null;
        $tz = SocialPostService::timezone($businessId);
        $period = MarketingOverview::period($text('range'), $text('from'), $text('to'), $tz);

        return view('admin.marketing', [
            'data' => $overview->build($businessId, $permissions, $period, $tz),
            'period' => $period,
            'tz' => $tz,
            'ranges' => MarketingOverview::RANGES,
            'maxDays' => MarketingOverview::MAX_DAYS,
        ]);
    }
}
