<?php

namespace App\Services\Social;

use App\Models\SocialConnection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Sign-in for Instagram (Instagram API with Instagram Login) and Threads. Both use the OAuth authorization code flow.
 * Neither documents PKCE, so the protection is a random, single-use state bound to one business and one user that
 * expires after 10 minutes. Short-lived tokens are swapped for 60-day tokens at once and refreshed before they expire.
 */
class SocialOAuthService
{
    public const STATE_TTL_MINUTES = 10;

    public function __construct(private readonly MetaGraphClient $client) {}

    public static function configured(string $provider): bool
    {
        return in_array($provider, SocialConnection::PUBLISHING_PROVIDERS, true) && (bool) config($provider.'.enabled')
            && filled(config($provider.'.app_id')) && filled(config($provider.'.app_secret')) && filled(config($provider.'.redirect_uri'));
    }

    /** What the business owner sees while the server keys for this app are missing. */
    public static function notReadyMessage(string $provider): string
    {
        return SocialEntitlements::label($provider).' posting is not available yet. We\'ll switch it on soon.';
    }

    /** @return array<int, string> */
    public function requestedScopes(string $provider): array
    {
        $scopes = (array) config($provider.'.scopes.basic');
        $optional = match ($provider) {
            'instagram' => ['messaging' => 'messaging_enabled', 'comments' => 'comments_enabled', 'insights' => 'insights_enabled'],
            'threads' => ['replies' => 'replies_enabled', 'insights' => 'insights_enabled', 'mentions' => 'mentions_enabled'],
            default => [],
        };
        foreach ($optional as $group => $flag) {
            if (config($provider.'.'.$flag)) {
                $scopes = array_merge($scopes, (array) config($provider.'.scopes.'.$group));
            }
        }

        return array_values(array_unique($scopes));
    }

    /** $anotherAccount: the person is adding a second account, so Instagram must ask them to sign in (it would otherwise reuse the account already signed in). */
    public function authorizationUrl(string $provider, int $businessId, int $userId, string $client, bool $anotherAccount = false): string
    {
        $state = Str::random(64);
        Cache::put($this->stateKey($state), ['provider' => $provider, 'business_id' => $businessId, 'user_id' => $userId, 'client' => $client], now()->addMinutes(self::STATE_TTL_MINUTES));
        $query = ['client_id' => config($provider.'.app_id'), 'redirect_uri' => config($provider.'.redirect_uri'), 'response_type' => 'code',
            'scope' => implode(',', $this->requestedScopes($provider)), 'state' => $state];
        if ($provider === 'instagram' && $anotherAccount) {
            // Only when adding another account: Instagram then asks to sign in, so the person can pick a different account.
            // Connecting the first account and reconnecting use the Instagram account already signed in, without the password again.
            $query['force_reauth'] = 'true';
        }
        if ($provider === 'facebook') {
            $query['auth_type'] = 'rerequest';
            if ($configId = config('facebook.login_config_id')) {
                unset($query['scope']);
                $query['config_id'] = $configId;
            }
        }

        return config($provider.'.oauth_authorize_url').'?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }

    /** Reads and removes the state in one step, so a replayed callback finds nothing. */
    public function consumeState(string $state): ?array
    {
        $key = $this->stateKey($state);

        return Cache::lock($key.'-lock', 10)->block(3, fn () => Cache::pull($key));
    }

    /**
     * Code -> short-lived token -> long-lived token.
     *
     * @return array{access_token: string, user_id: string, expires_in: int, permissions: array<int, string>}
     */
    public function exchangeCode(string $provider, string $code): array
    {
        $code = preg_replace('/#_$/', '', $code);
        $tokenUrl = $provider === 'instagram' ? config('instagram.oauth_token_url') : $this->client->rootUrl('threads', 'oauth/access_token');
        $response = $this->client->send($provider, fn () => $this->client->request()->asForm()->post($tokenUrl, [
            'client_id' => config($provider.'.app_id'), 'client_secret' => config($provider.'.app_secret'),
            'grant_type' => 'authorization_code', 'redirect_uri' => config($provider.'.redirect_uri'), 'code' => $code,
        ]), action: 'signing in');
        // Instagram has answered both {"data":[{...}]} and a flat object; Threads answers a flat object.
        $short = $response->json('data.0') ?? $response->json();
        if (empty($short['access_token']) || empty($short['user_id'])) {
            throw new SocialApiException(SocialEntitlements::label($provider).' did not return a sign-in token. Connect again.', 'META_NO_TOKEN');
        }
        $permissions = $short['permissions'] ?? [];
        $permissions = is_string($permissions) ? explode(',', $permissions) : (array) $permissions;

        $long = $this->client->send($provider, fn () => $this->client->request()->get($this->client->rootUrl($provider, 'access_token'), [
            'grant_type' => $provider === 'instagram' ? 'ig_exchange_token' : 'th_exchange_token',
            'client_secret' => config($provider.'.app_secret'), 'access_token' => $short['access_token'],
        ]), action: 'getting a long-lived sign-in')->json();
        if (empty($long['access_token'])) {
            throw new SocialApiException(SocialEntitlements::label($provider).' did not return a long-lived sign-in. Connect again.', 'META_NO_TOKEN');
        }

        return ['access_token' => (string) $long['access_token'], 'user_id' => (string) $short['user_id'],
            'expires_in' => (int) ($long['expires_in'] ?? 5184000), 'permissions' => array_values(array_filter(array_map('trim', $permissions)))];
    }

    /** @return array<string, mixed> */
    public function profile(string $provider, string $token): array
    {
        $fields = $provider === 'instagram'
            ? 'id,username,name,profile_picture_url,followers_count,media_count'
            : 'id,username,name,threads_profile_picture_url';

        return $this->client->send($provider, fn () => $this->client->request($token)->get($this->client->url($provider, 'me'), ['fields' => $fields]),
            action: 'reading the profile')->json();
    }

    /** One row per account per business; reconnecting the same account updates the row. */
    public function storeConnection(string $provider, int $businessId, int $userId, array $token, array $profile): SocialConnection
    {
        return DB::transaction(function () use ($provider, $businessId, $userId, $token, $profile) {
            $connection = SocialConnection::firstOrNew(['business_id' => $businessId, 'provider' => $provider, 'provider_user_id' => $token['user_id']]);
            $connection->fill([
                'public_id' => $connection->public_id ?: (string) Str::ulid(), 'user_id' => $userId,
                'alt_user_id' => isset($profile['id']) && (string) $profile['id'] !== $token['user_id'] ? (string) $profile['id'] : null,
                'username' => Str::limit((string) ($profile['username'] ?? ''), 95, '') ?: null,
                'name' => Str::limit((string) ($profile['name'] ?? $profile['username'] ?? SocialEntitlements::label($provider).' account'), 190, ''),
                'profile_picture_url' => self::safeImageUrl($profile['profile_picture_url'] ?? $profile['threads_profile_picture_url'] ?? null),
                'followers_count' => isset($profile['followers_count']) ? (int) $profile['followers_count'] : $connection->followers_count,
                'media_count' => isset($profile['media_count']) ? (int) $profile['media_count'] : $connection->media_count,
                'account_type' => match ($provider) {
                    'instagram' => 'professional',
                    'facebook' => 'page',
                    default => 'threads_profile',
                },
                'access_token' => $token['access_token'], 'expires_at' => $token['expires_in'] === null ? null : now()->addSeconds($token['expires_in']),
                'scopes' => $token['permissions'] ?: $this->requestedScopes($provider), 'status' => 'connected',
                'last_checked_at' => now(), 'token_refreshed_at' => now(), 'last_error' => null, 'expiry_warned_at' => null,
            ])->save();

            return $connection;
        });
    }

    /**
     * Instagram sends messages and comments only for accounts subscribed to the app.
     * Meta documents this call for the Instagram Login webhooks setup; the result is kept so Super Admin can see it.
     */
    public function subscribeWebhooks(SocialConnection $connection): bool
    {
        if ($connection->provider !== 'instagram' || (! config('instagram.messaging_enabled') && ! config('instagram.comments_enabled'))) {
            return false;
        }
        $fields = array_values(array_filter([config('instagram.messaging_enabled') ? 'messages' : null, config('instagram.comments_enabled') ? 'comments' : null]));
        try {
            $response = $this->client->send('instagram', fn () => $this->client->request($connection->access_token)->asForm()
                ->post($this->client->url('instagram', $connection->provider_user_id.'/subscribed_apps'), ['subscribed_fields' => implode(',', $fields)]), action: 'subscribing to webhooks');
            if ($response->json('success') !== true) {
                throw new SocialApiException('Instagram did not confirm the webhook subscription. Check the account again to retry.', 'META_WEBHOOK_SUBSCRIPTION_FAILED');
            }
            $connection->forceFill(['webhook_subscribed_at' => now(), 'webhook_error' => null])->save();

            return true;
        } catch (SocialApiException $e) {
            $connection->forceFill(['webhook_error' => Str::limit($e->getMessage(), 490)])->save();

            return false;
        }
    }

    /**
     * Long-lived tokens last 60 days and can be refreshed once they are at least 24 hours old.
     * A refused refresh marks the account "reconnect required" so nothing is published with a dead sign-in.
     */
    public function refresh(SocialConnection $connection): bool
    {
        try {
            $data = $this->client->send($connection->provider, fn () => $this->client->request()->get($this->client->rootUrl($connection->provider, 'refresh_access_token'), [
                'grant_type' => $connection->provider === 'instagram' ? 'ig_refresh_token' : 'th_refresh_token', 'access_token' => $connection->access_token,
            ]), action: 'refreshing the sign-in')->json();
            if (empty($data['access_token'])) {
                return false;
            }
            $connection->forceFill(['access_token' => $data['access_token'], 'expires_at' => now()->addSeconds((int) ($data['expires_in'] ?? 5184000)),
                'token_refreshed_at' => now(), 'expiry_warned_at' => null, 'last_error' => null])->save();
            SocialAudit::record($connection->business_id, null, $connection->provider, 'token.refreshed', 'social_connection', $connection->id);

            return true;
        } catch (SocialApiException $e) {
            if ($e->reconnect) {
                $this->markReconnect($connection, $e->getMessage());
            }

            return false;
        }
    }

    /** @return array{active: bool, message: string} */
    public function healthCheck(SocialConnection $connection): array
    {
        try {
            $profile = $connection->provider === 'facebook'
                ? app(FacebookPageOAuth::class)->profile($connection)
                : $this->profile($connection->provider, $connection->access_token);
            $connection->forceFill([
                'username' => Str::limit((string) ($profile['username'] ?? $connection->username), 95, '') ?: $connection->username,
                'profile_picture_url' => self::safeImageUrl($profile['profile_picture_url'] ?? $profile['threads_profile_picture_url'] ?? null) ?? $connection->profile_picture_url,
                'followers_count' => isset($profile['followers_count']) ? (int) $profile['followers_count'] : $connection->followers_count,
                'media_count' => isset($profile['media_count']) ? (int) $profile['media_count'] : $connection->media_count,
                'last_checked_at' => now(), 'last_error' => null, 'status' => 'connected',
            ])->save();

            return ['active' => true, 'message' => 'Connected and working.'];
        } catch (SocialApiException $e) {
            $connection->forceFill(['last_checked_at' => now(), 'last_error' => Str::limit($e->getMessage(), 490)])->save();
            if ($e->reconnect) {
                $this->markReconnect($connection, $e->getMessage());
            }

            return ['active' => false, 'message' => $e->getMessage()];
        }
    }

    public function markReconnect(SocialConnection $connection, string $reason): void
    {
        if ($connection->status === 'disconnected') {
            return;
        }
        $connection->forceFill(['status' => 'reconnect_required', 'last_error' => Str::limit($reason, 490)])->save();
        SocialAudit::record($connection->business_id, null, $connection->provider, 'account.reconnect_required', 'social_connection', $connection->id);
        SocialNotifier::connection($connection, 'reconnect_required', SocialEntitlements::label($connection->provider).' needs reconnecting',
            '@'.($connection->username ?: $connection->name).' must be connected again before Dhanode can publish or reply.');
    }

    /**
     * Disconnect: the token is wiped, scheduled posts through this account are cancelled and Instagram is asked
     * to stop sending its webhooks. Messages and comments already received stay with the business.
     */
    public function disconnect(SocialConnection $connection, ?int $userId, string $reason = 'Disconnected in Dhanode.'): void
    {
        if ($connection->provider === 'instagram' && $connection->status === 'connected' && $connection->webhook_subscribed_at) {
            rescue(fn () => $this->client->send('instagram', fn () => $this->client->request($connection->access_token)
                ->delete($this->client->url('instagram', $connection->provider_user_id.'/subscribed_apps')), action: 'unsubscribing webhooks'), null, false);
        }
        DB::transaction(function () use ($connection, $reason) {
            $connection->forceFill(['status' => 'disconnected', 'access_token' => '', 'expires_at' => null, 'webhook_subscribed_at' => null, 'last_error' => $reason])->save();
            app(SocialPostService::class)->cancelForConnection($connection, 'The '.SocialEntitlements::label($connection->provider).' account was disconnected.');
        });
        SocialAudit::record($connection->business_id, $userId, $connection->provider, 'account.disconnected', 'social_connection', $connection->id);
        SocialNotifier::connection($connection, 'disconnected', SocialEntitlements::label($connection->provider).' disconnected',
            '@'.($connection->username ?: $connection->name).' was disconnected. Scheduled posts for it were cancelled.');
    }

    /** Only https image links are kept; they are shown in <img> tags and never fetched by the server. */
    public static function safeImageUrl(mixed $url): ?string
    {
        return is_string($url) && str_starts_with($url, 'https://') && strlen($url) <= 2000 ? $url : null;
    }

    private function stateKey(string $state): string
    {
        return 'social-oauth-state:'.hash('sha256', $state);
    }
}
