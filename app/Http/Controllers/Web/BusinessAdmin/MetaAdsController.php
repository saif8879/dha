<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Http\Controllers\Controller;
use App\Services\WebParity\WorkspaceReportService;
use Illuminate\Support\Facades\DB;

class MetaAdsController extends Controller
{
    // 124: Social Accounts
    public function socialAccounts()
    {
        $businessId = (int) session('active_business_id');
        abort_unless($businessId, 403, 'Select a business first.');
        $accounts = DB::table('social_accounts')->where('business_id', $businessId)->get();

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
        $adAccounts = DB::table('ad_accounts')->where('business_id', $businessId)->get();

        return view('admin.meta-ads.ad-accounts', compact('adAccounts'));
    }

    // 127: Campaign List
    public function campaignList()
    {
        $businessId = (int) session('active_business_id');
        abort_unless($businessId, 403, 'Select a business first.');
        $campaigns = DB::table('ad_campaigns')->where('business_id', $businessId)->paginate(15);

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
        $adSets = DB::table('ad_sets')->where('business_id', $businessId)->get();

        return view('admin.meta-ads.ad-sets', compact('adSets'));
    }

    // 130: Create / Edit Ad Set
    public function createAdSet()
    {
        return view('admin.meta-ads.create-edit-ad-set');
    }

    // 131: Ads
    public function ads()
    {
        $businessId = (int) session('active_business_id');
        abort_unless($businessId, 403, 'Select a business first.');
        $ads = DB::table('ads')->where('business_id', $businessId)->get();

        return view('admin.meta-ads.ads', compact('ads'));
    }

    // 132: Create / Edit Ad
    public function createAd()
    {
        return view('admin.meta-ads.create-edit-ad');
    }

    // 133: Ad Creatives
    public function adCreatives()
    {
        $businessId = (int) session('active_business_id');
        abort_unless($businessId, 403, 'Select a business first.');
        $creatives = DB::table('ad_creatives')->where('business_id', $businessId)->get();

        return view('admin.meta-ads.ad-creatives', compact('creatives'));
    }

    // 134: Lead Forms & Mapping
    public function leadFormsMapping()
    {
        $businessId = (int) session('active_business_id');
        abort_unless($businessId, 403, 'Select a business first.');
        $forms = DB::table('ad_lead_forms')->where('business_id', $businessId)->get();

        return view('admin.meta-ads.lead-forms-mapping', compact('forms'));
    }

    // 135: Ad Lead Events
    public function adLeadEvents()
    {
        $businessId = (int) session('active_business_id');
        abort_unless($businessId, 403, 'Select a business first.');
        $events = DB::table('ad_lead_events')->where('business_id', $businessId)->get();

        return view('admin.meta-ads.ad-lead-events', compact('events'));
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
