<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Api\ApiEndpointService;
use App\Services\Meta\MetaLeadIngestionService;
use App\Support\ApiResponse;
use App\Support\AppLinks;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class MarketingController extends Controller
{
    public function __construct(private readonly ApiEndpointService $endpoints, private readonly MetaLeadIngestionService $metaLeads) {}

    public function createBusinessesSocialAccountsConnect(Request $request): Response
    {
        abort_unless(in_array(Str::lower((string) $request->route('provider')), ['meta', 'facebook'], true), 404);
        abort_unless(config('services.meta.enabled'), 503, 'Meta connection is not configured. Add META_APP_ID and META_APP_SECRET.');
        $business = $request->attributes->get('business');
        $state = Str::random(80);
        $redirectUri = config('services.meta.redirect_uri');
        DB::table('social_oauth_states')->insert([
            'state' => hash('sha256', $state), 'business_id' => $business->id,
            'user_id' => $request->user()->id, 'provider' => 'meta',
            'redirect_uri' => $redirectUri, 'expires_at' => now()->addMinutes(15),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $scopes = \App\Services\Meta\MetaMarketingService::scopes();
        $url = 'https://www.facebook.com/'.config('services.meta.graph_version').'/dialog/oauth?'.http_build_query([
            'client_id' => config('services.meta.app_id'), 'redirect_uri' => $redirectUri,
            'state' => $state, 'scope' => implode(',', $scopes), 'response_type' => 'code',
        ]);

        return ApiResponse::success(['authorization_url' => $url, 'expires_at' => now()->addMinutes(15)->toIso8601String()], 'Meta authorization URL created');
    }

    public function createBusinessesSocialAccountsCallback(Request $request): Response
    {
        $data = $request->validate(['code' => 'required|string', 'state' => 'required|string']);

        return ApiResponse::success($this->completeMetaOAuth($data['code'], $data['state']), 'Meta account connected');
    }

    public function createBusinessesSocialAccountsDisconnect(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $account = DB::table('social_accounts')->where('business_id', $business->id)->where('public_id', $request->route('account'))->first();
        abort_unless($account, 404);
        try {
            $token = Crypt::decryptString($account->access_token_encrypted);
            Http::delete($this->graphUrl('/me/permissions'), ['access_token' => $token]);
        } catch (\Throwable $e) {
            report($e);
        }
        DB::transaction(function () use ($account) {
            DB::table('social_accounts')->where('id', $account->id)->update([
                'status' => 'disconnected', 'access_token_encrypted' => Crypt::encryptString('revoked'),
                'token_expires_at' => null, 'updated_at' => now(),
            ]);
            DB::table('ad_accounts')->where('social_account_id', $account->id)->update(['status' => 'disconnected', 'updated_at' => now()]);
        });

        return ApiResponse::success(['disconnected' => true], 'Meta account disconnected');
    }

    public function metaOAuthRedirect(Request $request): Response
    {
        if ($request->filled('error')) {
            return response($this->oauthHtml(false, (string) $request->input('error_description', 'Facebook authorization was cancelled.')), 400);
        }
        try {
            $result = $this->completeMetaOAuth((string) $request->input('code'), (string) $request->input('state'));

            return response($this->oauthHtml(true, 'Connected '.$result['social_account']['account_name'].' successfully.'));
        } catch (\Throwable $e) {
            report($e);

            return response($this->oauthHtml(false, $e->getMessage()), 422);
        }
    }

    public function getBusinessesSocialAccounts(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $rows = DB::table('social_accounts')->where('business_id', $business->id)
            ->when($request->filled('provider'), fn ($q) => $q->where('provider', $request->input('provider')))
            ->orderByDesc('connected_at')->get();

        return ApiResponse::success($rows->map(function ($row) {
            $metadata = json_decode($row->metadata ?: '[]', true) ?: [];

            return [
                'public_id' => $row->public_id, 'provider' => $row->provider,
                'provider_account_id' => $row->provider_account_id, 'account_name' => $row->account_name,
                'account_type' => $row->account_type, 'status' => $row->status,
                'connected_at' => $row->connected_at, 'token_expires_at' => $row->token_expires_at,
                'last_synced_at' => $row->last_synced_at, 'pages' => $metadata['pages'] ?? [],
                'ad_account_count' => DB::table('ad_accounts')->where('social_account_id', $row->id)->where('status', 'active')->count(),
            ];
        })->values(), 'Connected social accounts loaded');
    }

    public function getBusinessesAdAccounts(Request $request): Response
    {
        $business = $request->attributes->get('business');

        return ApiResponse::success(DB::table('ad_accounts')->where('business_id', $business->id)->orderBy('name')->get()->map(fn ($row) => $this->safe($row))->values(), 'Ad accounts loaded');
    }

    public function createBusinessesAdCampaigns(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $data = $request->validate(['ad_account_id' => 'nullable|string|max:255', 'ad_account_name' => 'nullable|string|max:255', 'name' => 'required|string|max:255', 'objective' => 'required|string|max:100', 'daily_budget_minor' => 'nullable|integer|min:1|required_without:lifetime_budget_minor', 'lifetime_budget_minor' => 'nullable|integer|min:1|required_without:daily_budget_minor', 'currency' => 'nullable|string|size:3', 'starts_at' => 'nullable|date', 'ends_at' => 'nullable|date|after:starts_at', 'branch_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('branches', 'id')->where('business_id', $business->id)], 'platforms' => 'nullable|array|min:1', 'platforms.*' => 'string|in:facebook,instagram,messenger,audience_network']);
        $connectedExists = DB::table('ad_accounts')->where('business_id', $business->id)->where('status', 'active')->whereNotNull('social_account_id')->exists();
        $account = DB::table('ad_accounts')->where('business_id', $business->id)
            ->where('status', 'active')->whereNotNull('social_account_id')
            ->when(! empty($data['ad_account_id']), fn ($query) => $query->where(fn ($match) => $match->where('id', $data['ad_account_id'])->orWhere('provider_ad_account_id', $data['ad_account_id'])))
            ->orderByDesc('updated_at')->first();
        if (! $account && ! $connectedExists) {
            $accountId = DB::table('ad_accounts')->insertGetId(['business_id' => $business->id, 'social_account_id' => null, 'provider_ad_account_id' => $data['ad_account_id'], 'name' => $data['ad_account_name'] ?? $data['ad_account_id'], 'currency' => $data['currency'] ?? 'INR', 'timezone' => $business->timezone ?? 'Asia/Kolkata', 'status' => 'manual', 'metadata' => json_encode(['source' => 'legacy_api']), 'created_at' => now(), 'updated_at' => now()]);
            $account = DB::table('ad_accounts')->where('id', $accountId)->first();
        }
        abort_unless($account, 422, 'Select an active Meta Ad Account loaded from Facebook. Manual account IDs are not accepted while connected accounts are available.');
        $id = DB::table('ad_campaigns')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'branch_id' => $data['branch_id'] ?? null, 'ad_account_id' => $account->id, 'name' => $data['name'], 'objective' => $data['objective'], 'status' => 'draft', 'daily_budget_minor' => $data['daily_budget_minor'] ?? null, 'lifetime_budget_minor' => $data['lifetime_budget_minor'] ?? null, 'currency' => $data['currency'] ?? $account->currency ?? 'INR', 'starts_at' => $data['starts_at'] ?? null, 'ends_at' => $data['ends_at'] ?? null, 'created_by' => $request->user()->id, 'metadata' => json_encode(['platforms' => $data['platforms'] ?? []]), 'created_at' => now(), 'updated_at' => now()]);

        return ApiResponse::success($this->safe(DB::table('ad_campaigns')->where('id', $id)->first()), 'Campaign draft created', 201);
    }

    public function createAdCampaignsAdSets(Request $request): Response
    {
        $campaign = $this->campaign($request);
        $data = $request->validate(['name' => 'required|string|max:255', 'optimization_goal' => 'required|string|max:100', 'billing_event' => 'nullable|string|max:100', 'budget_minor' => 'required|integer|min:1', 'targeting' => 'required|array', 'targeting.locations' => 'required|array|min:1', 'targeting.age_min' => 'required|integer|min:13|max:65', 'targeting.age_max' => 'required|integer|min:13|max:65|gte:targeting.age_min', 'targeting.genders' => 'nullable|array', 'targeting.interests' => 'nullable|array', 'targeting.languages' => 'nullable|array', 'targeting.audience_summary' => 'nullable|string|max:2000', 'targeting.placements' => 'nullable|array', 'starts_at' => 'nullable|date', 'ends_at' => 'nullable|date|after:starts_at']);
        $id = DB::table('ad_sets')->insertGetId(array_merge($data, ['campaign_id' => $campaign->id, 'billing_event' => $data['billing_event'] ?? 'IMPRESSIONS', 'status' => 'draft', 'targeting' => json_encode($data['targeting']), 'created_at' => now(), 'updated_at' => now()]));

        return ApiResponse::success($this->safe(DB::table('ad_sets')->where('id', $id)->first()), 'Ad set created', 201);
    }

    public function createBusinessesAdCampaignsCreatives(Request $request): Response
    {
        $campaign = $this->campaign($request);
        $business = $request->attributes->get('business');
        $data = $request->validate(['name' => 'required|string|max:255', 'headline' => 'nullable|string|max:255', 'primary_text' => 'required|string|max:5000', 'description' => 'nullable|string|max:1000', 'call_to_action' => 'nullable|string|max:100', 'destination_url' => 'nullable|url:http,https|max:500', 'generated_asset_id' => 'nullable|integer']);
        $data['metadata'] = json_encode(['campaign_public_id' => $campaign->public_id]);
        $id = DB::table('ad_creatives')->insertGetId(array_merge($data, ['business_id' => $business->id, 'created_at' => now(), 'updated_at' => now()]));

        return ApiResponse::success($this->safe(DB::table('ad_creatives')->where('id', $id)->first()), 'Creative created', 201);
    }

    public function getBusinessesAdCampaignsReview(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $campaign = DB::table('ad_campaigns')
            ->leftJoin('ad_accounts', 'ad_accounts.id', '=', 'ad_campaigns.ad_account_id')
            ->where('ad_campaigns.business_id', $business->id)
            ->where('ad_campaigns.public_id', (string) $request->route('campaign'))
            ->first([
                'ad_campaigns.*',
                'ad_accounts.name as ad_account_name',
                'ad_accounts.provider_ad_account_id',
            ]);

        abort_unless($campaign, 404, 'Ad campaign not found');

        $adSets = DB::table('ad_sets')->where('campaign_id', $campaign->id)->get();
        $ads = DB::table('ads')->where('business_id', $business->id)->where('campaign_id', $campaign->id)->get();
        $creatives = DB::table('ad_creatives')
            ->where('business_id', $business->id)
            ->where('metadata', 'like', '%'.$campaign->public_id.'%')
            ->get();

        $checks = [
            'campaign' => (bool) $campaign->name && (bool) $campaign->objective,
            'ad_account' => (bool) $campaign->ad_account_id,
            'ad_sets' => $adSets->isNotEmpty(),
            'creatives' => $creatives->isNotEmpty(),
            'budget' => (bool) ($campaign->daily_budget_minor ?: $campaign->lifetime_budget_minor),
        ];
        $warnings = collect([
            ! $checks['ad_sets'] ? 'At least one ad set is required.' : null,
            ! $checks['creatives'] ? 'At least one creative is required.' : null,
            ! $checks['budget'] ? 'A campaign budget is required.' : null,
        ])->filter()->values();
        $publishable = ! in_array(false, $checks, true);

        return ApiResponse::success([
            'campaign' => $this->safe($campaign),
            'ad_sets' => $adSets->map(fn ($row) => $this->safe($row)),
            'ads' => $ads->map(fn ($row) => $this->safe($row)),
            'creatives' => $creatives->map(fn ($row) => $this->safe($row)),
            'warnings' => $warnings,
            'publishable' => $publishable,
            'readiness' => ['ready' => $publishable, 'checks' => $checks],
        ], 'Ad campaign review loaded');
    }

    public function createBusinessesAdCampaignsPublish(Request $request): Response
    {
        $campaign = $this->campaign($request);
        abort_unless(DB::table('ad_sets')->where('campaign_id', $campaign->id)->exists(), 422, 'Create an ad set before publishing.');
        abort_unless(DB::table('ad_creatives')->where('business_id', $campaign->business_id)->where('metadata', 'like', '%'.$campaign->public_id.'%')->exists(), 422, 'Create a creative before publishing.');
        $providerId = $campaign->provider_campaign_id;
        if (config('services.meta.enabled')) {
            $account = DB::table('ad_accounts')->where('id', $campaign->ad_account_id)->first();
            $social = $account?->social_account_id
                ? DB::table('social_accounts')->where('id', $account->social_account_id)->where('status', 'connected')->first()
                : null;
            abort_unless($social, 422, 'The selected Meta account is disconnected. Reconnect Facebook before publishing.');
            abort_if($social->token_expires_at && now()->greaterThan($social->token_expires_at), 422, 'Meta authorization expired. Reconnect Facebook before publishing.');
            $token = Crypt::decryptString($social->access_token_encrypted);
            $providerAccountId = Str::after((string) $account->provider_ad_account_id, 'act_');
            $response = Http::asForm()->post($this->graphUrl('/act_'.$providerAccountId.'/campaigns'), ['name' => $campaign->name, 'objective' => $campaign->objective, 'status' => 'PAUSED', 'special_ad_categories' => '[]', 'access_token' => $token]);
            abort_if($response->failed(), 502, 'Meta rejected the campaign: '.$response->json('error.message', 'Unknown provider error'));
            $providerId = (string) $response->json('id');
        }
        DB::table('ad_campaigns')->where('id', $campaign->id)->update(['provider_campaign_id' => $providerId, 'status' => config('services.meta.enabled') ? 'paused' : 'ready', 'published_at' => now(), 'last_synced_at' => now(), 'updated_at' => now()]);

        return ApiResponse::success($this->safe(DB::table('ad_campaigns')->where('id', $campaign->id)->first()), config('services.meta.enabled') ? 'Campaign published to Meta in paused state' : 'Campaign ready; Meta provider is not configured');
    }

    public function getBusinessesAdCampaigns(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $rows = DB::table('ad_campaigns')->where('business_id', $business->id)->orderByDesc('created_at')->paginate(max(1, min(100, $request->integer('limit', 20))));

        return ApiResponse::success(collect($rows->items())->map(fn ($r) => $this->safe($r))->values(), 'Campaigns loaded', 200, ['pagination' => ['current_page' => $rows->currentPage(), 'last_page' => $rows->lastPage(), 'total' => $rows->total()]]);
    }

    public function getBusinessesAdCampaignsPerformance(Request $request): Response
    {
        $campaign = $this->campaign($request);
        $totals = DB::table('ad_insights_daily')->where('campaign_id', $campaign->id)->selectRaw('COALESCE(SUM(impressions),0) impressions, COALESCE(SUM(reach),0) reach, COALESCE(SUM(clicks),0) clicks, COALESCE(SUM(spend_minor),0) spend_minor, COALESCE(SUM(leads),0) leads, COALESCE(SUM(conversions),0) conversions, COALESCE(SUM(revenue_minor),0) revenue_minor')->first();
        $daily = DB::table('ad_insights_daily')->where('campaign_id', $campaign->id)->orderBy('insight_date')->get()->map(fn ($r) => $this->safe($r));

        return ApiResponse::success(['campaign' => $this->safe($campaign), 'totals' => (array) $totals, 'daily' => $daily], 'Campaign performance loaded');
    }

    private function completeMetaOAuth(string $code, string $plainState): array
    {
        abort_if($code === '' || $plainState === '', 422, 'Missing Meta authorization code or state.');
        $state = DB::table('social_oauth_states')->where('state', hash('sha256', $plainState))->whereNull('consumed_at')->first();
        abort_unless($state && now()->lessThan($state->expires_at), 422, 'This Meta connection request expired. Start again.');
        // Connections started on the web use PKCE: Meta refuses the code without the matching verifier.
        $verifier = ! empty($state->code_verifier_encrypted) ? Crypt::decryptString($state->code_verifier_encrypted) : null;
        $short = Http::get($this->graphUrl('/oauth/access_token'), array_filter([
            'client_id' => config('services.meta.app_id'), 'client_secret' => config('services.meta.app_secret'),
            'redirect_uri' => $state->redirect_uri, 'code' => $code, 'code_verifier' => $verifier,
        ]));
        abort_if($short->failed(), 422, 'Meta token exchange failed: '.$short->json('error.message', 'Unknown error'));
        $long = Http::get($this->graphUrl('/oauth/access_token'), [
            'grant_type' => 'fb_exchange_token', 'client_id' => config('services.meta.app_id'),
            'client_secret' => config('services.meta.app_secret'), 'fb_exchange_token' => $short->json('access_token'),
        ]);
        $token = (string) ($long->successful() ? $long->json('access_token') : $short->json('access_token'));
        $expiresIn = (int) ($long->json('expires_in') ?: $short->json('expires_in') ?: 5184000);
        $profile = Http::get($this->graphUrl('/me'), ['fields' => 'id,name', 'access_token' => $token]);
        $ads = Http::get($this->graphUrl('/me/adaccounts'), ['fields' => 'id,account_id,name,currency,timezone_name,account_status,business', 'limit' => 100, 'access_token' => $token]);
        $pages = Http::get($this->graphUrl('/me/accounts'), ['fields' => 'id,name,instagram_business_account{id,username}', 'limit' => 100, 'access_token' => $token]);
        abort_if($profile->failed() || $ads->failed(), 422, 'Meta account details could not be loaded. Confirm Ads permissions and try again.');

        return DB::transaction(function () use ($state, $profile, $ads, $pages, $token, $expiresIn) {
            $existing = DB::table('social_accounts')->where('business_id', $state->business_id)
                ->where('provider', 'meta')->where('provider_account_id', $profile->json('id'))->first();
            $values = [
                'public_id' => $existing->public_id ?? (string) Str::ulid(), 'business_id' => $state->business_id,
                'provider' => 'meta', 'provider_account_id' => (string) $profile->json('id'),
                'account_name' => (string) $profile->json('name'), 'account_type' => 'facebook',
                'access_token_encrypted' => Crypt::encryptString($token), 'token_expires_at' => now()->addSeconds($expiresIn),
                'status' => 'connected', 'connected_by' => $state->user_id, 'connected_at' => now(),
                'last_synced_at' => now(), 'metadata' => json_encode(['pages' => $pages->successful() ? $pages->json('data', []) : []]),
                'updated_at' => now(),
            ];
            if ($existing) {
                DB::table('social_accounts')->where('id', $existing->id)->update($values);
                $socialId = $existing->id;
            } else {
                $values['created_at'] = now();
                $socialId = DB::table('social_accounts')->insertGetId($values);
            }
            $providerIds = [];
            foreach ($ads->json('data', []) as $ad) {
                $providerId = (string) ($ad['account_id'] ?? Str::after((string) ($ad['id'] ?? ''), 'act_'));
                if ($providerId === '') {
                    continue;
                }
                $providerIds[] = $providerId;
                DB::table('ad_accounts')->updateOrInsert(
                    ['business_id' => $state->business_id, 'provider_ad_account_id' => $providerId],
                    ['social_account_id' => $socialId, 'name' => $ad['name'] ?? $providerId,
                        'currency' => $ad['currency'] ?? 'INR', 'timezone' => $ad['timezone_name'] ?? 'UTC',
                        'status' => ((int) ($ad['account_status'] ?? 1)) === 1 ? 'active' : 'restricted',
                        'metadata' => json_encode(['provider_id' => $ad['id'] ?? 'act_'.$providerId, 'business' => $ad['business'] ?? null]),
                        'created_at' => now(), 'updated_at' => now()]
                );
            }
            DB::table('ad_accounts')->where('social_account_id', $socialId)
                ->whereNotIn('provider_ad_account_id', $providerIds ?: ['__none__'])
                ->update(['status' => 'unavailable', 'updated_at' => now()]);
            DB::table('social_oauth_states')->where('id', $state->id)->update(['consumed_at' => now(), 'updated_at' => now()]);

            return [
                'social_account' => ['public_id' => $existing->public_id ?? $values['public_id'], 'account_name' => $values['account_name'], 'status' => 'connected'],
                'pages' => $pages->successful() ? $pages->json('data', []) : [], 'ad_accounts' => $ads->json('data', []),
            ];
        });
    }

    private function graphUrl(string $path): string
    {
        return 'https://graph.facebook.com/'.config('services.meta.graph_version').$path;
    }

    private function oauthHtml(bool $success, string $message): string
    {
        $title = $success ? 'Facebook connected' : 'Connection failed';
        $color = $success ? '#166534' : '#991b1b';

        // On Android: a button back to the app's Meta Ads accounts screen (an App Link; the website page without the app).
        $appReturn = AppLinks::offersReturn(request()->userAgent())
            ? AppLinks::integrationReturn('meta-ads', $success ? 'connected' : 'error') : null;
        $button = $appReturn ? view('partials.app-return', ['appReturn' => $appReturn])->render() : '';

        return '<!doctype html><meta name="viewport" content="width=device-width"><title>'.$title.'</title><body style="font-family:Arial;padding:32px;background:#f8fafc"><div style="max-width:520px;margin:auto;background:white;padding:28px;border-radius:16px"><h2 style="color:'.$color.'">'.$title.'</h2><p>'.e($message).'</p>'.$button.'<p>You can close this page and return to the Dhanode app.</p></div></body>';
    }

    private function campaign(Request $request): object
    {
        $business = $request->attributes->get('business');
        $campaign = DB::table('ad_campaigns')->where('public_id', $request->route('campaign'))->where('business_id', $business->id)->first();
        abort_unless($campaign, 404);

        return $campaign;
    }

    private function safe(object $row): array
    {
        return collect((array) $row)->except(['id', 'business_id', 'branch_id', 'ad_account_id', 'social_account_id', 'created_by'])->map(function ($value, $key) {
            if (in_array($key, ['metadata', 'targeting'], true) && is_string($value)) {
                return json_decode($value, true) ?: [];
            }

            return $value;
        })->all();
    }

    public function getBusinessesMetaLeads(Request $request): Response
    {
        return $this->endpoints->execute($request, 172);
    }

    public function getBusinessesMetaLeads2(Request $request): Response
    {
        return $this->endpoints->execute($request, 173);
    }

    /** Meta checks the Lead Ads webhook URL with a GET request before sending leads. */
    public function verifyWebhooksMetaLeadAds(Request $request)
    {
        $challenge = $this->metaLeads->challenge($request);

        return $challenge === null ? response('Forbidden', 403) : response($challenge, 200)->header('Content-Type', 'text/plain');
    }

    public function createWebhooksMetaLeadAds(Request $request): Response
    {
        return ApiResponse::success($this->metaLeads->ingest($request), 'Meta lead webhook accepted');
    }
}
