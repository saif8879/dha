<?php

namespace App\Services\LinkedIn;

use App\Models\LinkedInConnection;
use App\Models\LinkedInDestination;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * OAuth 2.0 authorization code flow with "Sign In with LinkedIn using OpenID Connect" + "Share on LinkedIn".
 * The state is random, single use, bound to one business and one user, and expires after 10 minutes.
 */
class LinkedInOAuthService
{
    public const STATE_TTL_MINUTES = 10;

    /** Roles that may publish as a company page (Posts API permission table and organizationAcls). */
    private const POSTING_ROLES = ['ADMINISTRATOR', 'CONTENT_ADMINISTRATOR', 'CONTENT_ADMIN', 'DIRECT_SPONSORED_CONTENT_POSTER'];

    public function __construct(private readonly LinkedInClient $client) {}

    public static function configured(): bool
    {
        return (bool) config('linkedin.enabled') && filled(config('linkedin.client_id')) && filled(config('linkedin.client_secret')) && filled(config('linkedin.redirect_uri'));
    }

    /** @return array<int, string> */
    public function requestedScopes(): array
    {
        $scopes = config('linkedin.scopes.member');
        if (config('linkedin.organization_enabled')) {
            $scopes = array_merge($scopes, config('linkedin.scopes.organization'));
        }
        if (config('linkedin.analytics_enabled')) {
            $scopes = array_merge($scopes, config('linkedin.scopes.analytics'));
        }

        return array_values(array_unique($scopes));
    }

    public function authorizationUrl(int $businessId, int $userId, string $client): string
    {
        $state = Str::random(64);
        Cache::put($this->stateKey($state), ['business_id' => $businessId, 'user_id' => $userId, 'client' => $client], now()->addMinutes(self::STATE_TTL_MINUTES));

        return rtrim((string) config('linkedin.oauth_base'), '/').'/authorization?'.http_build_query([
            'response_type' => 'code', 'client_id' => config('linkedin.client_id'), 'redirect_uri' => config('linkedin.redirect_uri'),
            'state' => $state, 'scope' => implode(' ', $this->requestedScopes()),
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /** Reads and removes the state in one step, so a replayed callback finds nothing. */
    public function consumeState(string $state): ?array
    {
        $key = $this->stateKey($state);

        return Cache::lock($key.'-lock', 10)->block(3, fn () => Cache::pull($key));
    }

    /** @return array{access_token: string, expires_in: int, refresh_token?: string, refresh_token_expires_in?: int, scope?: string} */
    public function exchangeCode(string $code): array
    {
        $response = $this->client->send(fn () => Http::asForm()->acceptJson()->timeout(20)->post(rtrim((string) config('linkedin.oauth_base'), '/').'/accessToken', [
            'grant_type' => 'authorization_code', 'code' => $code, 'redirect_uri' => config('linkedin.redirect_uri'),
            'client_id' => config('linkedin.client_id'), 'client_secret' => config('linkedin.client_secret'),
        ]), action: 'signing in with LinkedIn');
        $token = $response->json();
        if (empty($token['access_token'])) {
            throw new LinkedInApiException('LinkedIn did not return an access token. Connect again.', 'LINKEDIN_NO_TOKEN');
        }

        return $token;
    }

    /** @return array{sub: string, name?: string, picture?: string, email?: string} */
    public function userInfo(string $accessToken): array
    {
        $info = $this->client->send(fn () => Http::withToken($accessToken)->acceptJson()->timeout(20)->get($this->client->url('/v2/userinfo')), action: 'reading the LinkedIn profile')->json();
        if (empty($info['sub']) || ! is_string($info['sub'])) {
            throw new LinkedInApiException('LinkedIn did not share the profile. Allow profile access and connect again.', 'LINKEDIN_NO_PROFILE');
        }

        return $info;
    }

    /** Saves the connection and its destinations. One row per LinkedIn member per business. */
    public function storeConnection(int $businessId, int $userId, array $token, array $profile): LinkedInConnection
    {
        $scopes = array_values(array_filter(preg_split('/[\s,]+/', (string) ($token['scope'] ?? '')) ?: []));
        $connection = DB::transaction(function () use ($businessId, $userId, $token, $profile, $scopes) {
            $connection = LinkedInConnection::firstOrNew(['business_id' => $businessId, 'member_sub' => $profile['sub']]);
            $connection->fill([
                'public_id' => $connection->public_id ?: (string) Str::ulid(), 'user_id' => $userId,
                'member_urn' => 'urn:li:person:'.$profile['sub'], 'name' => Str::limit((string) ($profile['name'] ?? 'LinkedIn member'), 190, ''),
                'email' => isset($profile['email']) ? Str::limit((string) $profile['email'], 190, '') : null,
                'picture_url' => $this->safeImageUrl($profile['picture'] ?? null),
                'access_token' => $token['access_token'], 'refresh_token' => $token['refresh_token'] ?? null,
                'expires_at' => now()->addSeconds((int) ($token['expires_in'] ?? 5184000)),
                'refresh_expires_at' => isset($token['refresh_token_expires_in']) ? now()->addSeconds((int) $token['refresh_token_expires_in']) : null,
                'scopes' => $scopes, 'status' => 'connected', 'last_checked_at' => now(), 'last_error' => null, 'expiry_warned_at' => null,
            ])->save();
            LinkedInDestination::updateOrCreate(['connection_id' => $connection->id, 'urn' => $connection->member_urn], [
                'public_id' => LinkedInDestination::where('connection_id', $connection->id)->where('urn', $connection->member_urn)->value('public_id') ?: (string) Str::ulid(),
                'business_id' => $businessId, 'type' => 'person', 'name' => $connection->name, 'logo_url' => $connection->picture_url, 'role' => 'MEMBER', 'is_active' => true,
            ]);

            return $connection;
        });
        $this->syncOrganizations($connection);

        return $connection->fresh();
    }

    /**
     * Company pages, only when LinkedIn approved the organization products for this app and the member granted them.
     * A page the member no longer administers is switched off (its scheduled posts then fail safely).
     */
    public function syncOrganizations(LinkedInConnection $connection): void
    {
        $organizations = LinkedInDestination::where('connection_id', $connection->id)->where('type', 'organization');
        if (! config('linkedin.organization_enabled') || ! $connection->hasScope('rw_organization_admin') || ! $connection->hasScope('w_organization_social')) {
            $organizations->update(['is_active' => false]);

            return;
        }
        $acls = $this->client->send(fn () => $this->client->rest($connection->access_token)->get($this->client->url('/rest/organizationAcls'), ['q' => 'roleAssignee', 'state' => 'APPROVED']), action: 'listing company pages')->json('elements', []);
        $seen = [];
        foreach (array_slice($acls, 0, 50) as $acl) {
            $urn = $acl['organization'] ?? $acl['organizationTarget'] ?? null;
            if (! is_string($urn) || ! preg_match('/^urn:li:organization:(\d+)$/', $urn, $m) || ! in_array($acl['role'] ?? '', self::POSTING_ROLES, true)) {
                continue;
            }
            $name = rescue(fn () => $this->client->send(fn () => $this->client->rest($connection->access_token)->get($this->client->url('/rest/organizations/'.$m[1])))->json('localizedName'), null, false);
            LinkedInDestination::updateOrCreate(['connection_id' => $connection->id, 'urn' => $urn], [
                'public_id' => LinkedInDestination::where('connection_id', $connection->id)->where('urn', $urn)->value('public_id') ?: (string) Str::ulid(),
                'business_id' => $connection->business_id, 'type' => 'organization', 'name' => Str::limit((string) ($name ?: 'Company page '.$m[1]), 190, ''),
                'role' => $acl['role'], 'is_active' => true,
            ]);
            $seen[] = $urn;
        }
        $organizations->whereNotIn('urn', $seen)->update(['is_active' => false]);
    }

    /**
     * Keeps the access token usable. LinkedIn issues refresh tokens only to approved Marketing Developer Platform
     * partners; without one, an expired token means the member must connect again.
     */
    public function ensureFreshToken(LinkedInConnection $connection): LinkedInConnection
    {
        if ($connection->status !== 'connected') {
            throw new LinkedInApiException('This LinkedIn account is not connected. Reconnect it first.', 'LINKEDIN_NOT_CONNECTED', reconnect: true);
        }
        if ($connection->expires_at && $connection->expires_at->gt(now()->addMinutes(5))) {
            return $connection;
        }
        if (! $connection->refresh_token || ($connection->refresh_expires_at && $connection->refresh_expires_at->isPast())) {
            $this->markReconnect($connection, 'The LinkedIn sign-in expired. Reconnect the account.');
            throw new LinkedInApiException('The LinkedIn sign-in expired. Reconnect the LinkedIn account.', 'LINKEDIN_TOKEN_EXPIRED', reconnect: true);
        }
        try {
            $token = $this->client->send(fn () => Http::asForm()->acceptJson()->timeout(20)->post(rtrim((string) config('linkedin.oauth_base'), '/').'/accessToken', [
                'grant_type' => 'refresh_token', 'refresh_token' => $connection->refresh_token,
                'client_id' => config('linkedin.client_id'), 'client_secret' => config('linkedin.client_secret'),
            ]), action: 'renewing the LinkedIn sign-in')->json();
        } catch (LinkedInApiException $e) {
            if (! $e->retryable) {
                $this->markReconnect($connection, 'LinkedIn did not renew the sign-in. Reconnect the account.');
                throw new LinkedInApiException('LinkedIn did not renew the sign-in. Reconnect the LinkedIn account.', 'LINKEDIN_REFRESH_FAILED', reconnect: true);
            }
            throw $e;
        }
        $connection->update(['access_token' => $token['access_token'], 'expires_at' => now()->addSeconds((int) ($token['expires_in'] ?? 5184000)),
            'refresh_token' => $token['refresh_token'] ?? $connection->refresh_token, 'expiry_warned_at' => null]);

        return $connection->fresh();
    }

    /**
     * Asks LinkedIn whether the token is still active and which scopes it carries (Token Introspection API).
     *
     * @return array{active: bool, status: string, scopes: array<int, string>}
     */
    public function healthCheck(LinkedInConnection $connection): array
    {
        $result = $this->client->send(fn () => Http::asForm()->acceptJson()->timeout(20)->post(rtrim((string) config('linkedin.oauth_base'), '/').'/introspectToken', [
            'client_id' => config('linkedin.client_id'), 'client_secret' => config('linkedin.client_secret'), 'token' => $connection->access_token,
        ]), action: 'checking the LinkedIn connection')->json();
        $active = (bool) ($result['active'] ?? false);
        $scopes = array_values(array_filter(preg_split('/[\s,]+/', (string) ($result['scope'] ?? '')) ?: [])) ?: ($connection->scopes ?? []);
        $values = ['last_checked_at' => now(), 'scopes' => $scopes];
        if (isset($result['expires_at']) && is_numeric($result['expires_at'])) {
            $values['expires_at'] = now()->setTimestamp((int) $result['expires_at']);
        }
        if (! $active) {
            $values += ['status' => 'reconnect_required', 'last_error' => 'LinkedIn reports this sign-in as '.($result['status'] ?? 'inactive').'. Reconnect the account.'];
        } elseif (! in_array('w_member_social', $scopes, true)) {
            $values += ['status' => 'reconnect_required', 'last_error' => 'Posting permission was removed on LinkedIn. Reconnect and allow posting.'];
        } else {
            $values += ['status' => 'connected', 'last_error' => null];
        }
        $connection->update($values);

        return ['active' => $active, 'status' => (string) ($result['status'] ?? ($active ? 'active' : 'inactive')), 'scopes' => $scopes];
    }

    public function markReconnect(LinkedInConnection $connection, string $reason): void
    {
        if ($connection->status === 'connected') {
            $connection->update(['status' => 'reconnect_required', 'last_error' => $reason]);
            LinkedInNotifier::connection($connection, 'linkedin_reconnect_required', 'LinkedIn reconnection required', $reason);
        }
    }

    /** Profile pictures are shown in the browser: only https addresses on LinkedIn's media hosts are kept. */
    private function safeImageUrl(mixed $url): ?string
    {
        if (! is_string($url) || strlen($url) > 2000) {
            return null;
        }
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return parse_url($url, PHP_URL_SCHEME) === 'https' && (str_ends_with($host, '.licdn.com') || str_ends_with($host, '.linkedin.com')) ? $url : null;
    }

    private function stateKey(string $state): string
    {
        return 'linkedin-oauth-'.hash('sha256', $state);
    }
}
