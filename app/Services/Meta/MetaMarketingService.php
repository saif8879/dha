<?php

namespace App\Services\Meta;

use App\Jobs\PublishMetaCampaign;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class MetaMarketingService
{
    /** Meta permissions asked for. Lead form discovery and the Page leadgen webhook need two more, after Meta approves them. */
    public static function scopes(): array
    {
        return array_merge(['ads_management', 'ads_read', 'business_management', 'pages_show_list', 'pages_read_engagement', 'leads_retrieval'],
            config('services.meta.lead_ads_enabled') ? ['pages_manage_ads', 'pages_manage_metadata'] : []);
    }

    public function authorization(int $businessId, int $userId): array
    {
        abort_unless(config('services.meta.enabled'), 503, 'Meta connection is not configured.');
        $state = Str::random(80);
        $verifier = Str::random(96);
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
        $redirect = (string) config('services.meta.redirect_uri');

        DB::table('social_oauth_states')->insert([
            'state' => hash('sha256', $state), 'business_id' => $businessId, 'user_id' => $userId,
            'provider' => 'meta', 'redirect_uri' => $redirect,
            'code_verifier_encrypted' => Crypt::encryptString($verifier),
            'expires_at' => now()->addMinutes(15), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $query = [
            'client_id' => config('services.meta.app_id'), 'redirect_uri' => $redirect, 'state' => $state,
            'scope' => implode(',', self::scopes()),
            'response_type' => 'code', 'code_challenge' => $challenge, 'code_challenge_method' => 'S256',
        ];

        return ['authorization_url' => 'https://www.facebook.com/'.config('services.meta.graph_version').'/dialog/oauth?'.http_build_query($query), 'expires_at' => now()->addMinutes(15)];
    }

    public function complete(string $code, string $plainState): object
    {
        abort_if($code === '' || $plainState === '', 422, 'Missing Meta authorization code or state.');
        $state = DB::table('social_oauth_states')->where('state', hash('sha256', $plainState))->whereNull('consumed_at')->first();
        abort_unless($state && now()->lessThan($state->expires_at), 422, 'This Meta connection request expired. Start again.');
        $token = Http::get($this->graph('/oauth/access_token'), [
            'client_id' => config('services.meta.app_id'), 'client_secret' => config('services.meta.app_secret'),
            'redirect_uri' => $state->redirect_uri, 'code' => $code,
            'code_verifier' => Crypt::decryptString($state->code_verifier_encrypted),
        ]);
        abort_if($token->failed(), 422, 'Meta token exchange failed: '.$token->json('error.message', 'Unknown error'));
        $accessToken = (string) $token->json('access_token');
        $profile = Http::get($this->graph('/me'), ['fields' => 'id,name', 'access_token' => $accessToken]);
        $ads = Http::get($this->graph('/me/adaccounts'), ['fields' => 'id,account_id,name,currency,timezone_name,account_status,business', 'limit' => 100, 'access_token' => $accessToken]);
        $pages = Http::get($this->graph('/me/accounts'), ['fields' => 'id,name,access_token,instagram_business_account{id,username}', 'limit' => 100, 'access_token' => $accessToken]);
        $businesses = Http::get($this->graph('/me/businesses'), ['fields' => 'id,name,owned_product_catalogs{id,name,products.limit(100){id,name,availability,price,image_url,url}}', 'limit' => 100, 'access_token' => $accessToken]);
        abort_if($profile->failed() || $ads->failed(), 422, 'Meta assets could not be loaded. Confirm Ads permissions and try again.');

        return DB::transaction(function () use ($state, $profile, $ads, $pages, $businesses, $accessToken, $token) {
            DB::table('social_oauth_states')->where('id', $state->id)->whereNull('consumed_at')->update(['consumed_at' => now(), 'updated_at' => now()]);
            $existing = DB::table('social_accounts')->where('business_id', $state->business_id)->where('provider', 'meta')->where('provider_account_id', $profile->json('id'))->first();
            $safePages = collect($pages->successful() ? $pages->json('data', []) : [])->map(function ($page) {
                unset($page['access_token']);
                return $page;
            })->values()->all();
            $values = [
                'public_id' => $existing->public_id ?? (string) Str::ulid(), 'business_id' => $state->business_id,
                'provider' => 'meta', 'provider_account_id' => (string) $profile->json('id'), 'account_name' => (string) $profile->json('name'),
                'account_type' => 'facebook', 'access_token_encrypted' => Crypt::encryptString($accessToken),
                'token_expires_at' => now()->addSeconds((int) ($token->json('expires_in') ?: 5184000)), 'status' => 'connected',
                'connected_by' => $state->user_id, 'connected_at' => now(), 'last_synced_at' => now(),
                'metadata' => json_encode(['pages' => $safePages, 'businesses' => $businesses->successful() ? $businesses->json('data', []) : []]), 'updated_at' => now(),
            ];
            if ($existing) DB::table('social_accounts')->where('id', $existing->id)->update($values);
            else $values['id'] = DB::table('social_accounts')->insertGetId($values + ['created_at' => now()]);
            $socialId = $existing->id ?? $values['id'];
            foreach ($ads->json('data', []) as $account) {
                DB::table('ad_accounts')->updateOrInsert(
                    ['business_id' => $state->business_id, 'provider_ad_account_id' => $account['id']],
                    ['social_account_id' => $socialId, 'name' => $account['name'] ?? $account['id'], 'currency' => $account['currency'] ?? null,
                     'timezone' => $account['timezone_name'] ?? null, 'status' => 'active', 'metadata' => json_encode($account), 'updated_at' => now(), 'created_at' => now()]
                );
            }
            return DB::table('social_accounts')->where('id', $socialId)->first();
        });
    }

    public function campaign(int $businessId, string $publicId): object
    {
        return DB::table('ad_campaigns')->where('business_id', $businessId)->where('public_id', $publicId)->firstOrFail();
    }

    public function queuePublish(object $campaign, int $userId, ?string $key = null): object
    {
        abort_unless(DB::table('ad_sets')->where('campaign_id', $campaign->id)->exists(), 422, 'Create an ad set before publishing.');
        abort_unless(DB::table('ad_creatives')->where('business_id', $campaign->business_id)->where('metadata', 'like', '%'.$campaign->public_id.'%')->exists(), 422, 'Create a creative before publishing.');
        $key ??= 'campaign:'.$campaign->public_id;
        $existing = DB::table('meta_operations')->where('business_id', $campaign->business_id)->where('operation', 'publish_campaign')->where('idempotency_key', $key)->first();
        if ($existing) return $existing;
        $id = DB::table('meta_operations')->insertGetId([
            'public_id' => (string) Str::ulid(), 'business_id' => $campaign->business_id, 'campaign_id' => $campaign->id,
            'requested_by' => $userId, 'operation' => 'publish_campaign', 'idempotency_key' => $key, 'status' => 'queued',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        PublishMetaCampaign::dispatch($id);
        return DB::table('meta_operations')->where('id', $id)->first();
    }

    public function disconnect(int $businessId, string $publicId): void
    {
        $account = DB::table('social_accounts')->where('business_id', $businessId)->where('public_id', $publicId)->firstOrFail();
        DB::transaction(function () use ($account) {
            DB::table('social_accounts')->where('id', $account->id)->update(['status' => 'disconnected', 'access_token_encrypted' => Crypt::encryptString('revoked'), 'token_expires_at' => null, 'updated_at' => now()]);
            DB::table('ad_accounts')->where('social_account_id', $account->id)->update(['status' => 'disconnected', 'updated_at' => now()]);
        });
    }

    public function graph(string $path): string
    {
        return 'https://graph.facebook.com/'.config('services.meta.graph_version').$path;
    }
}
