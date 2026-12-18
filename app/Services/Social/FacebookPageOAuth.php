<?php

namespace App\Services\Social;

use App\Models\SocialConnection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FacebookPageOAuth
{
    private const CONTENT_TASKS = ['CREATE_CONTENT', 'PROFILE_PLUS_CREATE_CONTENT', 'PROFILE_PLUS_FULL_CONTROL'];

    public function __construct(private readonly MetaGraphClient $client) {}

    public function discover(string $code, array $identity): array
    {
        $credentials = ['client_id' => config('facebook.app_id'), 'client_secret' => config('facebook.app_secret')];
        $short = $this->read('oauth/access_token', $credentials + ['redirect_uri' => config('facebook.redirect_uri'), 'code' => $code]);
        $long = $this->read('oauth/access_token', $credentials + [
            'grant_type' => 'fb_exchange_token', 'fb_exchange_token' => $this->requiredField($short, 'access_token'),
        ]);
        $token = $this->requiredField($long, 'access_token');
        $userId = $this->requiredField($this->read('me', ['fields' => 'id'], $token), 'id');
        $scopes = $this->pagesOf('me/permissions', [], $token)->where('status', 'granted')->pluck('permission')->all();
        if (array_diff(config('facebook.scopes.basic'), $scopes)) {
            throw ValidationException::withMessages(['permissions' => 'Allow the requested Facebook Page permissions to connect a Page.']);
        }

        $pages = $this->pagesOf('me/accounts', ['fields' => 'id,name,tasks,access_token'], $token)
            ->filter(fn ($page) => ctype_digit((string) ($page['id'] ?? '')) && filled($page['access_token'] ?? null)
                && array_intersect(self::CONTENT_TASKS, (array) ($page['tasks'] ?? [])) !== [])->keyBy('id')->all();
        if ($pages === []) {
            throw ValidationException::withMessages(['page' => 'No Facebook Pages with content access were found. Allow the Page in Facebook and connect again.']);
        }

        $selection = Str::random(64);
        Cache::put($this->key($selection), Crypt::encryptString(json_encode([
            'identity' => $identity, 'user_id' => $userId, 'scopes' => config('facebook.scopes.basic'), 'pages' => $pages,
        ], JSON_THROW_ON_ERROR)), now()->addMinutes(SocialOAuthService::STATE_TTL_MINUTES));

        return ['selection' => $selection, 'pages' => collect($pages)->map(fn ($page) => [
            'id' => $page['id'], 'name' => $page['name'] ?? 'Facebook Page',
        ])->values()];
    }

    public function takeSelection(string $selection): ?array
    {
        $key = $this->key($selection);
        $encrypted = Cache::lock($key.'-lock', 10)->block(3, fn () => Cache::pull($key));

        return $encrypted ? json_decode(Crypt::decryptString($encrypted), true, flags: JSON_THROW_ON_ERROR) : null;
    }

    public function connectPage(array $selection, string $pageId, SocialOAuthService $oauth, SocialEntitlements $entitlements): SocialConnection
    {
        $page = $selection['pages'][$pageId] ?? null;
        if (! $page) {
            throw ValidationException::withMessages(['page' => 'Choose a Facebook Page you granted access to.']);
        }
        $identity = $selection['identity'];
        $businessId = $identity['business_id'];
        $token = $page['access_token'];
        $profile = $this->pageProfile($token, $pageId);
        $profile['id'] = $selection['user_id'];

        return Cache::lock('facebook-page:'.$pageId, 15)->block(3, fn () => Cache::lock('facebook-business:'.$businessId, 15)->block(3,
            function () use ($oauth, $entitlements, $businessId, $identity, $pageId, $token, $selection, $profile) {
                if (SocialConnection::where('provider', 'facebook')->where('provider_user_id', $pageId)
                    ->where('business_id', '!=', $businessId)->where('status', '!=', 'disconnected')->exists()) {
                    throw ValidationException::withMessages(['page' => 'This Facebook Page is connected to another Dhanode business.']);
                }
                $entitlements->assertCanConnect($businessId, 'facebook', $pageId);

                return $oauth->storeConnection('facebook', $businessId, $identity['user_id'], [
                    'user_id' => $pageId, 'access_token' => $token, 'expires_in' => null, 'permissions' => $selection['scopes'],
                ], $profile);
            }
        ));
    }

    public function profile(SocialConnection $connection): array
    {
        return $this->pageProfile($connection->access_token, $connection->provider_user_id);
    }

    private function pageProfile(string $token, string $expectedId): array
    {
        $profile = $this->read('me', ['fields' => 'id,name,username,picture'], $token);
        if ((string) ($profile['id'] ?? '') !== $expectedId) {
            throw new SocialApiException('Facebook did not return the selected Page. Connect it again.', 'META_PAGE_MISMATCH', reconnect: true);
        }

        return $profile + ['profile_picture_url' => data_get($profile, 'picture.data.url')];
    }

    private function pagesOf(string $path, array $query, string $token): Collection
    {
        $rows = collect();
        $seen = [];
        do {
            $result = $this->read($path, $query + ['limit' => 100], $token);
            $rows = $rows->concat($result['data'] ?? []);
            $after = data_get($result, 'paging.cursors.after');
            if (! data_get($result, 'paging.next') || ! is_string($after) || isset($seen[$after])) {
                break;
            }
            $seen[$after] = true;
            $query['after'] = $after;
        } while (true);

        return $rows;
    }

    private function read(string $path, array $query, ?string $token = null): array
    {
        return $this->client->send('facebook', fn () => $this->client->request($token)
            ->get($this->client->url('facebook', $path), $query), action: 'connecting the Facebook Page')->json() ?? [];
    }

    private function requiredField(array $data, string $key): string
    {
        if (blank($data[$key] ?? null)) {
            throw new SocialApiException('Facebook did not return the sign-in information. Connect again.', 'META_NO_TOKEN');
        }

        return (string) $data[$key];
    }

    private function key(string $selection): string
    {
        return 'facebook-page-selection:'.hash('sha256', $selection);
    }
}
