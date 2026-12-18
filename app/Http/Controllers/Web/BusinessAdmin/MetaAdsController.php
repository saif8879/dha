<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Http\Controllers\Controller;
use App\Services\WebParity\ConnectionRecordsService;
use App\Services\WebParity\WorkspaceReportService;
use Illuminate\Support\Facades\DB;

class MetaAdsController extends Controller
{
    // 124: Social Accounts
    public function socialAccounts()
    {
        $businessId = (int) session('active_business_id');
        abort_unless($businessId, 403, 'Select a business first.');
        $accounts = DB::table('social_accounts')->where('business_id', $businessId)->orderByDesc('id')
            ->get(['id', 'public_id', 'account_name', 'status', 'metadata']);
        $adAccounts = DB::table('ad_accounts')->where('business_id', $businessId)->where('status', 'active')->whereIn('social_account_id', $accounts->pluck('id'))
            ->selectRaw('social_account_id, COUNT(*) as total')->groupBy('social_account_id')->pluck('total', 'social_account_id');
        foreach ($accounts as $account) {
            $account->ad_account_count = (int) ($adAccounts[$account->id] ?? 0);
            $account->pages = (array) (json_decode((string) $account->metadata, true)['pages'] ?? []);
        }

        return view('admin.meta-ads.social-accounts', compact('accounts'));
    }

    // 125: Connect Facebook / Instagram
    public function connectSocial()
    {
        return view('admin.meta-ads.connect-facebook-instagram');
    }

    // 126: Ad Accounts
    public function adAccounts()
    {
        $businessId = (int) session('active_business_id');
        abort_unless($businessId, 403, 'Select a business first.');

        return app(ConnectionRecordsService::class)->adAccounts($businessId);
    }

    // 127: Campaign List
    public function campaignList()
    {
        $businessId = (int) session('active_business_id');
        abort_unless($businessId, 403, 'Select a business first.');
        // Newest first, with the name of the ad account the campaign was made in (same business only).
        $campaigns = DB::table('ad_campaigns')
            ->leftJoin('ad_accounts', fn ($join) => $join->on('ad_accounts.id', '=', 'ad_campaigns.ad_account_id')->on('ad_accounts.business_id', '=', 'ad_campaigns.business_id'))
            ->where('ad_campaigns.business_id', $businessId)->orderByDesc('ad_campaigns.id')
            ->select('ad_campaigns.*', 'ad_accounts.name as ad_account_name', 'ad_accounts.provider_ad_account_id as ad_account_provider_id', 'ad_accounts.currency as ad_account_currency')
            ->paginate(15);

        return view('admin.meta-ads.campaign-list', compact('campaigns'));
    }

    // 128: Create / Edit Campaign
    public function createCampaign()
    {
        return view('admin.meta-ads.create-edit-campaign');
    }

    // 129: Ad Sets
    public function adSets()
    {
        $businessId = (int) session('active_business_id');
        abort_unless($businessId, 403, 'Select a business first.');
        $adSets = DB::table('ad_sets')->join('ad_campaigns', 'ad_campaigns.id', '=', 'ad_sets.campaign_id')->where('ad_campaigns.business_id', $businessId)
            ->latest('ad_sets.id')->get(['ad_sets.*', 'ad_campaigns.name as campaign_name', 'ad_campaigns.public_id as campaign_public_id', 'ad_campaigns.currency as campaign_currency']);

        return view('admin.meta-ads.ad-sets', compact('adSets'));
    }

    // 130: Create / Edit Ad Set
    public function createAdSet()
    {
        // An ad set belongs to a campaign, so it is made in the campaign steps.
        return redirect()->route('admin.meta-ads.create-edit-campaign');
    }

    // 131: Ads
    public function ads()
    {
        $businessId = (int) session('active_business_id');
        abort_unless($businessId, 403, 'Select a business first.');
        $ads = DB::table('ads')->leftJoin('ad_campaigns', 'ad_campaigns.id', '=', 'ads.campaign_id')->leftJoin('ad_creatives', 'ad_creatives.id', '=', 'ads.creative_id')->where('ads.business_id', $businessId)
            ->latest('ads.id')->get(['ads.*', 'ad_campaigns.name as campaign_name', 'ad_creatives.headline', 'ad_creatives.call_to_action']);

        return view('admin.meta-ads.ads', compact('ads'));
    }

    // 132: Create / Edit Ad
    public function createAd()
    {
        return redirect()->route('admin.meta-ads.create-edit-campaign');
    }

    // 133: Ad Creatives
    public function adCreatives()
    {
        $businessId = (int) session('active_business_id');
        abort_unless($businessId, 403, 'Select a business first.');

        return app(ConnectionRecordsService::class)->adCreatives($businessId);
    }

    // 134: Lead Forms & Mapping
    public function leadFormsMapping()
    {
        $businessId = (int) session('active_business_id');
        abort_unless($businessId, 403, 'Select a business first.');

        return app(ConnectionRecordsService::class)->leadForms($businessId);
    }

    // 135: Ad Lead Events
    public function adLeadEvents()
    {
        $businessId = (int) session('active_business_id');
        abort_unless($businessId, 403, 'Select a business first.');

        return app(ConnectionRecordsService::class)->leadEvents(request(), $businessId);
    }

    // 136: Ads Insights Dashboard
    public function insightsDashboard()
    {
        return app(WorkspaceReportService::class)->show('ads');
    }

    // 137: Ad Sync Errors
    public function syncErrors()
    {
        $businessId = (int) session('active_business_id');
        abort_unless($businessId > 0, 404, 'Select a business first.');
        $operations = DB::table('meta_operations')->where('business_id', $businessId)->whereIn('status', ['failed', 'retrying'])->orderByDesc('updated_at')->paginate(30);

        return view('admin.meta-ads.ad-sync-errors', compact('operations'));
    }
}
