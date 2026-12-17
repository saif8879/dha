<?php

namespace App\Services\Meta;

use App\Services\Social\SocialApiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Facebook and Instagram Lead Ads through the business's connected Meta account (Graph API).
 * Page access tokens are requested when needed and never stored.
 */
class MetaLeadAdsService
{
    public const LEAD_FIELDS = 'id,created_time,field_data,ad_id,ad_name,adset_id,adset_name,campaign_id,campaign_name,form_id,platform,is_organic';

    /** Active Meta connections of a business, newest first. */
    public function accounts(int $businessId)
    {
        return DB::table('social_accounts')->where('business_id', $businessId)->where('provider', 'meta')->where('status', 'connected')->orderByDesc('id')->get();
    }

    /** Businesses whose connected Meta account manages this Facebook Page. */
    public function businessesForPage(string $pageId): array
    {
        return DB::table('social_accounts')->where('provider', 'meta')->where('status', 'connected')->get()
            ->filter(fn ($a) => collect(json_decode((string) $a->metadata, true)['pages'] ?? [])->contains(fn ($p) => (string) ($p['id'] ?? '') === $pageId))
            ->map(fn ($a) => ['business_id' => (int) $a->business_id, 'social_account_id' => (int) $a->id])->unique('business_id')->values()->all();
    }

    public function token(object $account): string
    {
        return Crypt::decryptString((string) $account->access_token_encrypted);
    }

    /** One lead's answers and ad details. Needs leads_retrieval on the connected Meta account. */
    public function fetchLead(object $account, string $leadId): array
    {
        return $this->get($account, $leadId, ['fields' => self::LEAD_FIELDS], 'reading the lead');
    }

    /** Lead forms of every Page the Meta account manages. Needs pages_manage_ads (the Page token is requested on the fly). */
    public function forms(int $businessId): array
    {
        $forms = [];
        foreach ($this->accounts($businessId) as $account) {
            foreach (json_decode((string) $account->metadata, true)['pages'] ?? [] as $page) {
                $pageId = (string) ($page['id'] ?? '');
                if ($pageId === '') {
                    continue;
                }
                try {
                    $pageToken = $this->pageToken($account, $pageId);
                    $rows = (array) $this->get(null, $pageId.'/leadgen_forms', ['fields' => 'id,name,status,locale,questions{key,label,type}', 'limit' => 100, 'access_token' => $pageToken], 'listing lead forms')['data'] ?? [];
                    foreach ($rows as $form) {
                        $forms[] = ['page_id' => $pageId, 'page_name' => $page['name'] ?? null, 'social_account_id' => (int) $account->id, 'error' => null] + $form;
                    }
                } catch (SocialApiException $e) {
                    $forms[] = ['page_id' => $pageId, 'page_name' => $page['name'] ?? null, 'social_account_id' => (int) $account->id, 'error' => $e->getMessage()];
                }
            }
        }

        return $forms;
    }

    /** Turns on the leadgen webhook for a Page. Needs pages_manage_metadata. */
    public function subscribePage(int $businessId, string $pageId): void
    {
        $account = $this->accounts($businessId)->first(fn ($a) => collect(json_decode((string) $a->metadata, true)['pages'] ?? [])->contains(fn ($p) => (string) ($p['id'] ?? '') === $pageId));
        abort_unless($account, 404, 'This Page is not part of your connected Meta account.');
        $pageToken = $this->pageToken($account, $pageId);
        $response = $this->call(fn () => Http::asForm()->connectTimeout(10)->timeout(30)->post($this->url($pageId.'/subscribed_apps'), ['subscribed_fields' => 'leadgen', 'access_token' => $pageToken]), 'subscribing the Page');
        if (empty($response['success'])) {
            throw new SocialApiException('Meta did not confirm the Page subscription.', 'META_SUBSCRIBE_FAILED', 502);
        }
    }

    private function pageToken(object $account, string $pageId): string
    {
        $token = (string) ($this->get($account, $pageId, ['fields' => 'access_token'], 'reading the Page')['access_token'] ?? '');
        if ($token === '') {
            throw new SocialApiException('Meta did not give access to this Page. Reconnect Meta and allow Page access.', 'META_PAGE_ACCESS', 403);
        }

        return $token;
    }

    private function get(?object $account, string $path, array $query, string $action): array
    {
        if ($account) {
            $query['access_token'] = $this->token($account);
        }

        return $this->call(fn () => Http::connectTimeout(10)->timeout(30)->get($this->url($path), $query), $action);
    }

    private function call(callable $request, string $action): array
    {
        try {
            $response = $request();
        } catch (ConnectionException) {
            throw new SocialApiException('Meta could not be reached while '.$action.'. Try again shortly.', 'META_UNREACHABLE', 503, retryable: true);
        }
        if ($response->failed()) {
            $code = (int) $response->json('error.code', 0);
            $message = Str::limit((string) $response->json('error.message', 'Unknown error'), 300);
            throw new SocialApiException('Meta refused '.$action.': '.$message, 'META_'.$code, $response->status(), retryable: $response->status() >= 500 || in_array($code, [4, 17, 32, 613], true),
                reconnect: $code === 190);
        }

        return (array) $response->json();
    }

    private function url(string $path): string
    {
        return 'https://graph.facebook.com/'.config('services.meta.graph_version').'/'.ltrim($path, '/');
    }
}
