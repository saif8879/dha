<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SocialComment;
use App\Models\SocialConnection;
use App\Models\SocialConversation;
use App\Models\SocialPost;
use App\Models\SocialPostDestination;
use App\Services\Auth\RbacService;
use App\Services\Platform\SchedulerHeartbeat;
use App\Services\Social\FacebookPageOAuth;
use App\Services\Social\MetaGraphClient;
use App\Services\Social\SocialAnalyticsService;
use App\Services\Social\SocialApiException;
use App\Services\Social\SocialAudit;
use App\Services\Social\SocialAutomation;
use App\Services\Social\SocialEntitlements;
use App\Services\Social\SocialInboxService;
use App\Services\Social\SocialNotifier;
use App\Services\Social\SocialOAuthService;
use App\Services\Social\SocialPostService;
use App\Services\Social\SocialPresenter;
use App\Services\Social\ThreadsEngagementService;
use App\Support\ApiResponse;
use App\Support\AppLinks;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Instagram and Threads accounts, settings and analytics. Every action checks the person's permission here. */
class SocialController extends Controller
{
    public function __construct(
        private readonly SocialOAuthService $oauth,
        private readonly SocialEntitlements $entitlements,
        private readonly SocialAutomation $automation,
        private readonly FacebookPageOAuth $facebook,
    ) {}

    public static function authorizeSocial(Request $r, string $permission): int
    {
        abort_unless(app(RbacService::class)->allows($r->attributes->get('business_permissions', []), $permission), 403, 'Your role does not allow this action.');

        return (int) $r->attributes->get('business')->id;
    }

    public static function provider(Request $r): string
    {
        $provider = (string) $r->route('provider');
        abort_unless(in_array($provider, SocialConnection::PROVIDERS, true), 404);

        return $provider;
    }

    public function overview(Request $r)
    {
        $bid = self::authorizeSocial($r, 'social.view');
        $rbac = app(RbacService::class);
        $permissions = $r->attributes->get('business_permissions', []);
        $providers = [];
        foreach (SocialConnection::PUBLISHING_PROVIDERS as $provider) {
            $destinations = SocialPostDestination::where('business_id', $bid)->where('provider', $provider);
            $providers[$provider] = [
                'configured' => SocialOAuthService::configured($provider),
                'setup_message' => SocialOAuthService::configured($provider) ? null : SocialOAuthService::notReadyMessage($provider),
                'capabilities' => match ($provider) {
                    'instagram' => ['publishing' => true, 'messaging' => (bool) config('instagram.messaging_enabled'), 'comments' => (bool) config('instagram.comments_enabled'), 'insights' => (bool) config('instagram.insights_enabled')],
                    'threads' => ['publishing' => true, 'replies' => (bool) config('threads.replies_enabled'), 'mentions' => (bool) config('threads.mentions_enabled'), 'insights' => (bool) config('threads.insights_enabled')],
                    'facebook' => ['publishing' => true],
                },
                'formats' => SocialPostService::FORMATS[$provider],
                // Not secrets: the addresses to type into the Meta app settings.
                'redirect_uri' => config($provider.'.redirect_uri'), 'webhook_url' => config($provider.'.webhook_url'),
                'plan' => $this->entitlements->for($bid, $provider), 'usage' => $this->entitlements->usage($bid, $provider),
                'accounts' => SocialConnection::where('business_id', $bid)->where('provider', $provider)->where('status', '!=', 'disconnected')->orderBy('id')->get()
                    ->map(fn ($c) => SocialPresenter::connection($c))->values(),
                'summary' => [
                    'published' => (clone $destinations)->where('status', 'published')->count(),
                    'scheduled' => (clone $destinations)->whereIn('status', ['scheduled', 'queued'])->count(),
                    'failed' => (clone $destinations)->where('status', 'failed')->count(),
                    'verification_required' => (clone $destinations)->where('status', 'verification_required')->count(),
                    'unread_messages' => $provider === 'instagram' ? (int) SocialConversation::where('business_id', $bid)->sum('unread_count') : null,
                    'new_comments' => SocialComment::where('business_id', $bid)->where('provider', $provider)->where('status', 'new')->count(),
                ],
            ];
        }

        return ApiResponse::success([
            'providers' => $providers,
            'posts' => ['drafts' => SocialPost::where('business_id', $bid)->where('status', 'draft')->count(),
                'scheduled' => SocialPost::where('business_id', $bid)->where('status', 'scheduled')->count(),
                'partially_published' => SocialPost::where('business_id', $bid)->where('status', 'partially_published')->count()],
            'permissions' => collect(['view', 'create', 'update', 'delete', 'manage', 'inbox'])->mapWithKeys(fn ($a) => [$a => $rbac->allows($permissions, 'social.'.$a)]),
            'scheduler' => ['running' => SchedulerHeartbeat::running()],
            'me' => ['id' => $r->user()->public_id, 'name' => $r->user()->name],
            'timezone' => SocialPostService::timezone($bid),
        ]);
    }

    public function connect(Request $r)
    {
        $bid = self::authorizeSocial($r, 'social.manage');
        $provider = (string) $r->route('provider');
        if (! SocialOAuthService::configured($provider)) {
            return ApiResponse::error(SocialOAuthService::notReadyMessage($provider), 'SOCIAL_NOT_CONFIGURED', 422);
        }
        $data = $r->validate(['client' => 'nullable|in:web,mobile', 'another_account' => 'nullable|boolean']);
        if ($provider !== 'facebook') {
            // Someone who already has an account here may be reconnecting it (an expired sign-in): that is not a new
            // account. "Add another account" is, so it gets the plain check.
            $adding = (bool) ($data['another_account'] ?? false);
            $this->entitlements->assertCanConnect($bid, $provider, renewingUserId: $adding ? null : (int) $r->user()->id);
        }

        return ApiResponse::success(['url' => $this->oauth->authorizationUrl($provider, $bid, $r->user()->id, $data['client'] ?? 'mobile', (bool) ($data['another_account'] ?? false)),
            'expires_in_minutes' => SocialOAuthService::STATE_TTL_MINUTES, 'scopes' => $this->oauth->requestedScopes($provider)]);
    }

    /** Instagram or Threads sends the person back here. Only the single-use state saved at connect time is trusted. */
    public function callback(Request $r, string $provider)
    {
        $label = SocialEntitlements::label($provider);
        $state = (string) $r->query('state', '');
        if (strlen($state) !== 64 || ! ctype_alnum($state)) {
            return $this->finish($provider, null, 'error', 'This '.$label.' sign-in link is not valid. Start again from Dhanode.', 400);
        }
        $identity = $this->oauth->consumeState($state);
        if (! $identity || ($identity['provider'] ?? null) !== $provider) {
            return $this->finish($provider, null, 'error', 'This '.$label.' sign-in expired or was already used. Start again from Dhanode.', 410);
        }
        if ($r->filled('error') || ! $r->filled('code')) {
            return $this->finish($provider, $identity, 'cancelled', $label.' connection was cancelled. Nothing was changed.', 200);
        }
        if (! $this->canCompleteConnection($identity) || ! SocialOAuthService::configured($provider)) {
            return $this->finish($provider, $identity, 'error', 'You can no longer connect '.$label.' for this business.', 403);
        }
        try {
            if ($provider === 'facebook') {
                $selection = $this->facebook->discover((string) $r->query('code'), $identity);

                return response()->view('social.callback', $selection + ['provider' => $provider, 'result' => 'select', 'message' => ''])
                    ->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
            }
            $token = $this->oauth->exchangeCode($provider, (string) $r->query('code'));
            $publish = SocialConnection::PUBLISHING_SCOPES[$provider];
            if ($token['permissions'] !== [] && ! in_array($publish, $token['permissions'], true)) {
                return $this->finish($provider, $identity, 'error', 'Publishing permission was not granted. Connect again and allow Dhanode to publish.', 422);
            }
            $profile = $this->oauth->profile($provider, $token['access_token']);
            $other = SocialConnection::where('provider', $provider)->where('provider_user_id', $token['user_id'])->where('status', '!=', 'disconnected')
                ->where('business_id', '!=', $identity['business_id'])->exists();
            if ($other) {
                return $this->finish($provider, $identity, 'error', 'This '.$label.' account is already connected to another Dhanode business. Disconnect it there first.', 409);
            }
            $this->entitlements->assertCanConnect($identity['business_id'], $provider, $token['user_id']);
            $connection = $this->oauth->storeConnection($provider, $identity['business_id'], $identity['user_id'], $token, $profile);
            $this->oauth->subscribeWebhooks($connection);
            SocialAudit::record($identity['business_id'], $identity['user_id'], $provider, 'account.connected', 'social_connection', $connection->id, ['scopes' => $connection->scopes]);
            SocialNotifier::connection($connection, 'connected', $label.' connected', '@'.($connection->username ?: $connection->name).' is connected to Dhanode.');

            return $this->finish($provider, $identity, 'connected', $label.' connected as @'.($connection->username ?: $connection->name).'.', 200);
        } catch (ValidationException $e) {
            return $this->finish($provider, $identity, 'error', (string) collect($e->errors())->flatten()->first(), 422);
        } catch (SocialApiException $e) {
            Log::warning($label.' connection failed', ['code' => $e->errorCode, 'status' => $e->status, 'business_id' => $identity['business_id']]);

            return $this->finish($provider, $identity, 'error', $label.' connection failed: '.$e->getMessage(), 502);
        }
    }

    public function selectFacebookPage(Request $r)
    {
        $data = $r->validate(['selection' => 'required|string|alpha_num:ascii|size:64', 'page_id' => 'required|string|regex:/^\d{1,40}$/']);
        $selection = $this->facebook->takeSelection($data['selection']);
        if (! $selection) {
            return $this->finish('facebook', null, 'error', 'This Page selection expired or was already used. Start again from Dhanode.', 410);
        }
        $identity = $selection['identity'];
        if (! $this->canCompleteConnection($identity) || ! SocialOAuthService::configured('facebook')) {
            return $this->finish('facebook', $identity, 'error', 'You can no longer connect Facebook for this business.', 403);
        }
        try {
            $connection = $this->facebook->connectPage($selection, $data['page_id'], $this->oauth, $this->entitlements);
            SocialAudit::record($identity['business_id'], $identity['user_id'], 'facebook', 'account.connected', 'social_connection', $connection->id, ['scopes' => $connection->scopes]);
            SocialNotifier::connection($connection, 'connected', 'Facebook Page connected', $connection->name.' is connected to Dhanode.');

            return $this->finish('facebook', $identity, 'connected', $connection->name.' is connected to Dhanode.', 200);
        } catch (ValidationException $e) {
            return $this->finish('facebook', $identity, 'error', (string) collect($e->errors())->flatten()->first(), 422);
        } catch (SocialApiException $e) {
            return $this->finish('facebook', $identity, 'error', $e->getMessage(), 502);
        }
    }

    private function canCompleteConnection(array $identity): bool
    {
        $businessId = $identity['business_id'];
        $userId = $identity['user_id'];
        $member = DB::table('business_user')->where('business_id', $businessId)->where('user_id', $userId)->where('employment_status', 'active')->first();
        $rbac = app(RbacService::class);

        return $member && ($rbac->isBusinessAdmin($userId, $businessId)
            || $rbac->allows($rbac->effectivePermissions($userId, $businessId, $member->role_id), 'social.manage'));
    }

    private function finish(string $provider, ?array $identity, string $result, string $message, int $status)
    {
        if (($identity['client'] ?? null) === 'web') {
            $page = $provider === 'facebook' ? 'social' : $provider;

            return redirect('/admin/'.$page.'?'.http_build_query(['social' => $result, 'message' => $message]));
        }

        // On Android the page offers a button back to the app's integration screen (an App Link).
        $appReturn = AppLinks::offersReturn(request()->userAgent())
            ? AppLinks::integrationReturn($provider, $result, $identity['business_id'] ?? null) : null;

        return response()->view('social.callback', ['provider' => $provider, 'result' => $result, 'message' => $message, 'appReturn' => $appReturn], $status)
            ->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function accounts(Request $r)
    {
        $bid = self::authorizeSocial($r, 'social.view');

        return ApiResponse::success(SocialConnection::where('business_id', $bid)->when($r->query('provider'), fn ($q, $p) => $q->where('provider', $p))
            ->orderByRaw("CASE WHEN status = 'disconnected' THEN 1 ELSE 0 END")->orderByDesc('id')->limit(100)->get()->map(fn ($c) => SocialPresenter::connection($c))->values());
    }

    public function check(Request $r)
    {
        $bid = self::authorizeSocial($r, 'social.manage');
        $connection = $this->findConnection($bid, $r);
        abort_if($connection->status === 'disconnected', 422, 'This account is disconnected. Connect it again.');
        abort_if($connection->provider === 'facebook' && ! SocialOAuthService::configured('facebook'), 422, SocialOAuthService::notReadyMessage('facebook'));
        $result = $this->oauth->healthCheck($connection);
        if ($result['active'] && $connection->provider === 'instagram') {
            $this->oauth->subscribeWebhooks($connection);
        }

        return ApiResponse::success(['result' => $result, 'account' => SocialPresenter::connection($connection->fresh())]);
    }

    public function disconnect(Request $r)
    {
        $bid = self::authorizeSocial($r, 'social.manage');
        $connection = $this->findConnection($bid, $r);
        if ($connection->status !== 'disconnected') {
            $this->oauth->disconnect($connection, $r->user()->id);
        }

        return ApiResponse::success(SocialPresenter::connection($connection->fresh()));
    }

    public function settings(Request $r)
    {
        $bid = self::authorizeSocial($r, 'social.view');

        return ApiResponse::success($this->automation->settings($bid, self::provider($r)));
    }

    public function saveSettings(Request $r)
    {
        $bid = self::authorizeSocial($r, 'social.manage');
        $provider = self::provider($r);
        $rules = $provider === 'instagram' ? [
            'auto_reply' => 'sometimes|boolean', 'ai_hours' => 'sometimes|in:always,outside_hours', 'confidence_fallback' => 'sometimes|boolean',
            'welcome_message' => 'nullable|string|max:900', 'away_message' => 'nullable|string|max:900', 'handoff_message' => 'nullable|string|max:900', 'fallback_message' => 'nullable|string|max:900',
            'business_hours' => 'sometimes|array', 'business_hours.enabled' => 'sometimes|boolean', 'business_hours.days' => 'sometimes|array', 'business_hours.days.*' => 'integer|between:1,7',
            'business_hours.start' => 'sometimes|date_format:H:i', 'business_hours.end' => 'sometimes|date_format:H:i',
            'escalation_keywords' => 'sometimes|array|max:50', 'escalation_keywords.*' => 'string|max:60', 'hide_keywords' => 'sometimes|array|max:100', 'hide_keywords.*' => 'string|max:60',
            'pause_ai_on_app_reply' => 'sometimes|boolean', 'comment_ai_reply' => 'sometimes|boolean', 'auto_hide_links' => 'sometimes|boolean',
        ] : ['default_reply_control' => 'sometimes|in:everyone,accounts_you_follow,mentioned_only,followers_only', 'reply_ai_suggestions' => 'sometimes|boolean'];
        $settings = $this->automation->saveSettings($bid, $provider, $r->validate($rules));
        SocialAudit::record($bid, $r->user()->id, $provider, 'settings.updated', null, null, array_keys($r->all()));

        return ApiResponse::success($settings);
    }

    public function analytics(Request $r, SocialAnalyticsService $analytics)
    {
        $bid = self::authorizeSocial($r, 'social.view');
        [$provider, $from, $to, $connectionId] = $this->range($r, $bid);
        abort_unless($this->entitlements->for($bid, $provider)['analytics'], 403, 'Analytics are not part of your plan.');

        return ApiResponse::success($analytics->summary($bid, $provider, $from, $to, $connectionId));
    }

    public function export(Request $r, SocialAnalyticsService $analytics)
    {
        $bid = self::authorizeSocial($r, 'social.view');
        [$provider, $from, $to, $connectionId] = $this->range($r, $bid);
        abort_unless($this->entitlements->for($bid, $provider)['analytics'], 403, 'Analytics are not part of your plan.');
        $followers = $r->validate(['report' => 'nullable|in:posts,followers'])['report'] ?? 'posts';
        $csv = $followers === 'followers'
            ? $analytics->followersCsv(SocialConnection::where('business_id', $bid)->where('provider', $provider)->when($connectionId, fn ($q) => $q->whereKey($connectionId))->get(), $provider, $from, $to)
            : $analytics->csv($bid, $provider, $from, $to);

        return response($csv, 200, ['Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$provider.'-'.($followers === 'followers' ? 'followers' : 'report').'-'.$from->toDateString().'-'.$to->toDateString().'.csv"', 'Cache-Control' => 'no-store']);
    }

    public function syncAnalytics(Request $r, SocialAnalyticsService $analytics)
    {
        $bid = self::authorizeSocial($r, 'social.view');
        $provider = $r->validate(['provider' => ['required', Rule::in(SocialConnection::PROVIDERS)]])['provider'];
        $results = [];
        foreach (SocialConnection::where('business_id', $bid)->where('provider', $provider)->where('status', 'connected')->get() as $c) {
            try {
                $results[] = ['account' => $c->username] + $analytics->sync($c);
            } catch (SocialApiException $e) {
                $results[] = ['account' => $c->username, 'error' => $e->getMessage()];
            }
        }

        return ApiResponse::success($results);
    }

    public function syncThreads(Request $r, ThreadsEngagementService $threads)
    {
        $bid = self::authorizeSocial($r, 'social.inbox');
        $results = [];
        foreach (SocialConnection::where('business_id', $bid)->where('provider', 'threads')->where('status', 'connected')->get() as $c) {
            try {
                $results[] = ['account' => $c->username] + $threads->sync($c);
            } catch (SocialApiException $e) {
                $results[] = ['account' => $c->username, 'error' => $e->getMessage()];
            }
        }

        return ApiResponse::success($results);
    }

    /** Posts as Instagram or Threads lists them, including ones made outside Dhanode (read live, not stored). */
    public function remotePosts(Request $r, MetaGraphClient $client, ThreadsEngagementService $threads)
    {
        $bid = self::authorizeSocial($r, 'social.view');
        $connection = $this->findConnection($bid, $r);
        abort_unless($connection->isUsable(), 422, 'Reconnect this account first.');
        $after = $r->query('after');
        try {
            if ($connection->provider === 'threads') {
                return ApiResponse::success($threads->posts($connection, is_string($after) ? $after : null));
            }
            $response = $client->send('instagram', fn () => $client->request($connection->access_token)->get($client->url('instagram', 'me/media'), array_filter([
                'fields' => 'id,caption,media_type,media_product_type,permalink,thumbnail_url,media_url,timestamp,like_count,comments_count', 'limit' => 24,
                'after' => is_string($after) ? $after : null])), action: 'listing posts');

            return ApiResponse::success(['data' => (array) $response->json('data', []), 'next' => $response->json('paging.cursors.after')]);
        } catch (SocialApiException $e) {
            return ApiResponse::error($e->getMessage(), $e->errorCode, 502);
        }
    }

    /** Comments of one Instagram post, read live and stored (so they can be answered from the inbox). */
    public function mediaComments(Request $r, MetaGraphClient $client, SocialInboxService $inbox)
    {
        $bid = self::authorizeSocial($r, 'social.inbox');
        $connection = $this->findConnection($bid, $r);
        abort_unless($connection->provider === 'instagram' && $connection->isUsable(), 422, 'Reconnect this Instagram account first.');
        $media = (string) $r->route('media');
        abort_unless(preg_match('/^\d{5,30}$/', $media) === 1, 404);
        try {
            $rows = (array) $client->send('instagram', fn () => $client->request($connection->access_token)->get($client->url('instagram', $media.'/comments'),
                ['fields' => 'id,text,timestamp,username,from', 'limit' => 50]), action: 'reading comments')->json('data', []);
        } catch (SocialApiException $e) {
            return ApiResponse::error($e->getMessage(), $e->errorCode, 502);
        }
        foreach ($rows as $row) {
            $inbox->receiveInstagramComment($connection, ['id' => $row['id'] ?? null, 'text' => $row['text'] ?? '', 'from' => $row['from'] ?? ['username' => $row['username'] ?? null], 'media' => ['id' => $media]]);
        }

        return ApiResponse::success(SocialComment::with('connection')->where('connection_id', $connection->id)->where('provider_media_id', $media)->latest('id')->limit(100)->get()
            ->map(fn ($c) => SocialPresenter::comment($c))->values());
    }

    private function findConnection(int $bid, Request $r): SocialConnection
    {
        return SocialConnection::where('business_id', $bid)->where('public_id', (string) $r->route('connection'))->firstOrFail();
    }

    /** @return array{0: string, 1: Carbon, 2: Carbon, 3: ?int} */
    private function range(Request $r, int $bid): array
    {
        $data = $r->validate(['provider' => ['required', Rule::in(SocialConnection::PROVIDERS)], 'range' => 'nullable|in:today,7d,30d,90d,custom',
            'from' => 'nullable|date|required_if:range,custom', 'to' => 'nullable|date|after_or_equal:from', 'account' => 'nullable|string|max:40']);
        $tz = SocialPostService::timezone($bid);
        $to = isset($data['to']) ? Carbon::parse($data['to'], $tz)->endOfDay() : now($tz)->endOfDay();
        $from = match ($data['range'] ?? '30d') {
            'today' => now($tz)->startOfDay(), '7d' => now($tz)->subDays(6)->startOfDay(), '90d' => now($tz)->subDays(89)->startOfDay(),
            'custom' => Carbon::parse($data['from'], $tz)->startOfDay(), default => now($tz)->subDays(29)->startOfDay(),
        };
        if ($from->diffInDays($to) > 366) {
            throw ValidationException::withMessages(['from' => 'Choose a range of at most one year.']);
        }
        $connectionId = isset($data['account']) ? SocialConnection::where('business_id', $bid)->where('public_id', $data['account'])->value('id') : null;

        return [$data['provider'], $from->setTimezone(config('app.timezone')), $to->setTimezone(config('app.timezone')), $connectionId];
    }
}
