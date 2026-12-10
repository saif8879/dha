<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Http\Controllers\Controller;
use App\Services\Meta\MetaMarketingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MetaCampaignWizardController extends Controller
{
    public function __construct(private readonly MetaMarketingService $meta) {}

    private function businessId(): int
    {
        abort_unless(session()->has('active_business_id'), 404, 'Select a business first.');
        return (int) session('active_business_id');
    }

    public function start(Request $request)
    {
        return redirect()->away($this->meta->authorization($this->businessId(), (int) $request->user()->id)['authorization_url']);
    }

    public function disconnect(string $account)
    {
        $this->meta->disconnect($this->businessId(), $account);
        return back()->with('success', 'Meta account disconnected. Existing history was preserved.');
    }

    public function campaign(Request $request)
    {
        $id = $this->businessId();
        $campaign = $request->filled('campaign') ? $this->meta->campaign($id, (string) $request->input('campaign')) : null;
        $adAccounts = DB::table('ad_accounts')->where('business_id', $id)->where('status', 'active')->whereNotNull('social_account_id')->orderBy('name')->get();
        return view('admin.meta-ads.create-edit-campaign', compact('campaign', 'adAccounts'));
    }

    public function saveCampaign(Request $request)
    {
        $id = $this->businessId();
        $data = $request->validate(['campaign' => 'nullable|string|size:26', 'ad_account_id' => 'required|integer', 'name' => 'required|string|max:255',
            'objective' => 'required|in:OUTCOME_LEADS,OUTCOME_TRAFFIC,OUTCOME_SALES', 'daily_budget' => 'required|numeric|min:100',
            'starts_at' => 'nullable|date', 'ends_at' => 'nullable|date|after:starts_at', 'platforms' => 'required|array|min:1', 'platforms.*' => 'in:facebook,instagram,messenger,audience_network']);
        $account = DB::table('ad_accounts')->where('id', $data['ad_account_id'])->where('business_id', $id)->where('status', 'active')->whereNotNull('social_account_id')->first();
        abort_unless($account, 422, 'Select an active Meta Ad Account loaded from Facebook.');
        $values = ['ad_account_id' => $account->id, 'name' => $data['name'], 'objective' => $data['objective'], 'daily_budget_minor' => (int) round($data['daily_budget'] * 100),
            'currency' => $account->currency ?: 'INR', 'starts_at' => $data['starts_at'] ?? null, 'ends_at' => $data['ends_at'] ?? null,
            'status' => 'draft', 'metadata' => json_encode(['platforms' => $data['platforms'], 'wizard_step' => 1]), 'updated_at' => now()];
        if (! empty($data['campaign'])) {
            $campaign = $this->meta->campaign($id, $data['campaign']);
            abort_if($campaign->provider_campaign_id, 422, 'Published campaigns cannot be edited here.');
            DB::table('ad_campaigns')->where('id', $campaign->id)->update($values);
        } else {
            $values += ['public_id' => (string) Str::ulid(), 'business_id' => $id, 'created_by' => $request->user()->id, 'created_at' => now()];
            $campaign = DB::table('ad_campaigns')->where('id', DB::table('ad_campaigns')->insertGetId($values))->first();
        }
        return redirect()->route('admin.meta-ads.wizard.ad-set', $campaign->public_id)->with('success', 'Campaign draft saved.');
    }

    public function adSet(string $campaign)
    {
        $campaign = $this->meta->campaign($this->businessId(), $campaign);
        $adSet = DB::table('ad_sets')->where('campaign_id', $campaign->id)->first();
        return view('admin.meta-ads.create-edit-ad-set', compact('campaign', 'adSet'));
    }

    public function saveAdSet(Request $request, string $campaign)
    {
        $campaign = $this->meta->campaign($this->businessId(), $campaign);
        $data = $request->validate(['name' => 'required|string|max:255', 'location' => 'required|string|max:255', 'min_age' => 'required|integer|min:13|max:65',
            'max_age' => 'required|integer|min:13|max:65|gte:min_age', 'interests' => 'nullable|string|max:1000', 'optimization_goal' => 'required|string|max:100', 'budget' => 'required|numeric|min:100']);
        $targeting = ['locations' => array_values(array_filter(array_map('trim', explode(',', $data['location'])))), 'age_min' => $data['min_age'], 'age_max' => $data['max_age'],
            'interests' => array_values(array_filter(array_map('trim', explode(',', $data['interests'] ?? ''))))];
        DB::table('ad_sets')->updateOrInsert(['campaign_id' => $campaign->id], ['name' => $data['name'], 'optimization_goal' => $data['optimization_goal'], 'billing_event' => 'IMPRESSIONS',
            'budget_minor' => (int) round($data['budget'] * 100), 'targeting' => json_encode($targeting), 'status' => 'draft', 'updated_at' => now(), 'created_at' => now()]);
        return redirect()->route('admin.meta-ads.wizard.creative', $campaign->public_id)->with('success', 'Audience and budget saved.');
    }

    public function creative(string $campaign)
    {
        $campaign = $this->meta->campaign($this->businessId(), $campaign);
        $creative = DB::table('ad_creatives')->where('business_id', $campaign->business_id)->where('metadata', 'like', '%'.$campaign->public_id.'%')->first();
        $accounts = DB::table('social_accounts')->where('business_id', $campaign->business_id)->where('status', 'connected')->get();
        $pages = $accounts->flatMap(fn ($row) => json_decode($row->metadata ?: '{}', true)['pages'] ?? [])->values();
        $catalogs = $accounts->flatMap(fn ($row) => collect(json_decode($row->metadata ?: '{}', true)['businesses'] ?? [])->flatMap(fn ($business) => $business['owned_product_catalogs']['data'] ?? []))->values();
        return view('admin.meta-ads.create-edit-ad', compact('campaign', 'creative', 'pages', 'catalogs'));
    }

    public function saveCreative(Request $request, string $campaign)
    {
        $campaign = $this->meta->campaign($this->businessId(), $campaign);
        $data = $request->validate(['name' => 'required|string|max:255', 'headline' => 'required|string|max:255', 'primary_text' => 'required|string|max:5000', 'description' => 'nullable|string|max:1000',
            'cta' => 'required|in:GET_QUOTE,LEARN_MORE,SIGN_UP,SHOP_NOW', 'destination_url' => 'required|url:http,https|max:500', 'page_id' => 'required|string|max:255', 'catalog_id' => 'nullable|string|max:255', 'product_id' => 'nullable|string|max:255']);
        $pageIds = DB::table('social_accounts')->where('business_id', $campaign->business_id)->where('status', 'connected')->get()->flatMap(fn ($row) => json_decode($row->metadata ?: '{}', true)['pages'] ?? [])->pluck('id');
        abort_unless($pageIds->contains($data['page_id']), 422, 'Select a Facebook Page loaded from the connected account.');
        $catalogs = DB::table('social_accounts')->where('business_id', $campaign->business_id)->where('status', 'connected')->get()->flatMap(fn ($row) => collect(json_decode($row->metadata ?: '{}', true)['businesses'] ?? [])->flatMap(fn ($business) => $business['owned_product_catalogs']['data'] ?? []));
        if (! empty($data['catalog_id'])) {
            $catalog = $catalogs->firstWhere('id', $data['catalog_id']);
            abort_unless($catalog, 422, 'Select a catalog loaded from the connected Meta account.');
            if (! empty($data['product_id'])) abort_unless(collect($catalog['products']['data'] ?? [])->contains('id', $data['product_id']), 422, 'Select a product from the chosen Meta catalog.');
        }
        $values = ['name' => $data['name'], 'headline' => $data['headline'], 'primary_text' => $data['primary_text'], 'description' => $data['description'] ?? null,
            'call_to_action' => $data['cta'], 'destination_url' => $data['destination_url'], 'metadata' => json_encode(['campaign_public_id' => $campaign->public_id, 'page_id' => $data['page_id'], 'catalog_id' => $data['catalog_id'] ?? null, 'product_id' => $data['product_id'] ?? null]), 'updated_at' => now()];
        $existing = DB::table('ad_creatives')->where('business_id', $campaign->business_id)->where('metadata', 'like', '%'.$campaign->public_id.'%')->first();
        $existing ? DB::table('ad_creatives')->where('id', $existing->id)->update($values) : DB::table('ad_creatives')->insert($values + ['business_id' => $campaign->business_id, 'created_at' => now()]);
        return redirect()->route('admin.meta-ads.wizard.review', $campaign->public_id)->with('success', 'Creative saved.');
    }

    public function review(string $campaign)
    {
        $campaign = $this->meta->campaign($this->businessId(), $campaign);
        $adAccount = DB::table('ad_accounts')->where('id', $campaign->ad_account_id)->first();
        $adSet = DB::table('ad_sets')->where('campaign_id', $campaign->id)->first();
        $creative = DB::table('ad_creatives')->where('business_id', $campaign->business_id)->where('metadata', 'like', '%'.$campaign->public_id.'%')->first();
        $operation = DB::table('meta_operations')->where('campaign_id', $campaign->id)->latest('id')->first();
        return view('admin.meta-ads.review', compact('campaign', 'adAccount', 'adSet', 'creative', 'operation'));
    }

    public function publish(Request $request, string $campaign)
    {
        $campaign = $this->meta->campaign($this->businessId(), $campaign);
        $operation = $this->meta->queuePublish($campaign, (int) $request->user()->id, $request->header('Idempotency-Key'));
        return back()->with('success', 'Publish queued: '.$operation->public_id);
    }
}
